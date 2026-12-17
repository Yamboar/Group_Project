"""LLM-backed explanation engine (hybrid companion to the rule-based engine).

Design goals
------------
* The OR engine remains the single source of truth. The LLM never computes or
  invents results; it only verbalizes the verified solver trace.
* Drop-in shape: ``generate_transportation_explanation`` and
  ``generate_assignment_explanation`` return the same ``SolutionExplanation``
  object as ``xai.explanation_engine.ExplanationEngine``.
* Graceful fallback: when no LLM is configured, the rule-based explanations are
  returned unchanged, so the application always works offline.

Configuration (environment variables)
-------------------------------------
LLM_PROVIDER       "openai" (default) or "ollama"
LLM_API_KEY        API key for OpenAI-compatible providers
LLM_BASE_URL       Base URL (default https://api.openai.com/v1)
LLM_MODEL          Model name (default gpt-4o-mini)
LLM_TIMEOUT        Request timeout seconds (default 60)
LLM_MAX_TRACE_CHARS  Max characters of trace sent to the model (default 12000)
"""

from __future__ import annotations

import json
import math
import os
import re
import urllib.error
import urllib.request
from typing import Any, Dict, List, Optional, Tuple

from xai.events import SolutionExplanation
from xai.explanation_engine import ExplanationEngine
from xai.humanize import mapper_from_result, humanize_structure

try:  # backend.serializers is intentionally dependency-light
    from backend.serializers import _to_serializable
except Exception:  # pragma: no cover - defensive for standalone use
    def _to_serializable(obj: Any) -> Any:  # type: ignore
        return obj


SYSTEM_PROMPT = (
    "You are an Operations Research tutor embedded in an Explainable AI system. "
    "You receive a VERIFIED solver trace (structured JSON) and must explain it in "
    "clear natural language. Rules you must follow:\n"
    "1. Use ONLY facts and numbers present in the trace. Never invent values, "
    "cells, iterations, or results.\n"
    "2. If a number is not in the trace, do not state it.\n"
    "3. Explain WHY decisions were made (selection, tie-breaks, penalties, "
    "reduced costs, degeneracy, optimality), not just what happened.\n"
    "4. Keep mathematical notation readable; define symbols briefly.\n"
    "5. Be accurate over being verbose. If the trace does not justify a claim, "
    "say so.\n"
    "6. If the trace contains an `optimized_solution`, that is the FINAL answer. "
    "The `initial_solution` is only the starting point; never describe the "
    "initial allocation as optimal when an optimized solution exists.\n"
)


class LLMExplanationEngine:
    """Generate explanations with an LLM, grounded on solver events."""

    def __init__(self) -> None:
        self.rule_engine = ExplanationEngine()
        self.provider = os.getenv("LLM_PROVIDER", "openai").strip().lower()
        self.model = os.getenv("LLM_MODEL", "gpt-4o-mini")
        default_base = (
            "http://localhost:11434" if self.provider == "ollama"
            else "https://api.openai.com/v1"
        )
        self.base_url = os.getenv("LLM_BASE_URL", default_base).rstrip("/")
        self.api_key = (
            os.getenv("LLM_API_KEY")
            or os.getenv("OPENAI_API_KEY")
            or ""
        )
        self.timeout = float(os.getenv("LLM_TIMEOUT", "60"))
        self.max_trace_chars = int(os.getenv("LLM_MAX_TRACE_CHARS", "12000"))
        # Optional: "low" | "medium" | "high" for reasoning models (Groq gpt-oss).
        self.reasoning_effort = os.getenv("LLM_REASONING_EFFORT", "").strip()
        self.enabled = bool(self.api_key) or self.provider == "ollama"

    # ── Configuration / status ───────────────────────────────────────────────

    def status(self) -> Dict[str, Any]:
        return {
            "enabled": self.enabled,
            "provider": self.provider,
            "model": self.model,
            "base_url": self.base_url,
            "mode": "llm" if self.enabled else "rule_based_fallback",
        }

    # ── HTTP plumbing (stdlib only) ──────────────────────────────────────────

    def _post_json(self, url: str, payload: Dict[str, Any], headers: Dict[str, str]) -> Dict[str, Any]:
        data = json.dumps(payload).encode("utf-8")
        req = urllib.request.Request(url, data=data, method="POST")
        req.add_header("Content-Type", "application/json")
        # Some providers (e.g. Groq behind Cloudflare) reject urllib's default UA.
        req.add_header("User-Agent", "XAI-OR/1.0")
        for k, v in headers.items():
            req.add_header(k, v)
        with urllib.request.urlopen(req, timeout=self.timeout) as resp:
            return json.loads(resp.read().decode("utf-8"))

    def _chat(self, messages: List[Dict[str, str]], temperature: float = 0.2, max_tokens: int = 1500) -> str:
        if not self.enabled:
            raise RuntimeError("LLM is not configured.")

        if self.provider == "ollama":
            url = f"{self.base_url}/api/chat"
            payload = {
                "model": self.model,
                "messages": messages,
                "stream": False,
                "options": {"temperature": temperature, "num_predict": max_tokens},
            }
            out = self._post_json(url, payload, {})
            return (out.get("message") or {}).get("content", "") or ""

        url = f"{self.base_url}/chat/completions"
        payload = {
            "model": self.model,
            "messages": messages,
            "temperature": temperature,
            "max_tokens": max_tokens,
        }
        if self.reasoning_effort:
            payload["reasoning_effort"] = self.reasoning_effort
        headers = {"Authorization": f"Bearer {self.api_key}"}
        out = self._post_json(url, payload, headers)
        choices = out.get("choices") or []
        if not choices:
            return ""
        return (choices[0].get("message") or {}).get("content", "") or ""

    # ── Grounding helpers ────────────────────────────────────────────────────

    def _compact_trace(self, solution_data: Dict[str, Any]) -> str:
        """Serialize the solver result, keeping the essentials within budget.

        The full result is huge (events, duplicated problems, every reduced
        cost). We keep the final solution and the reasoning events, drop
        duplicated payloads, and only then trim events if still too long.
        """
        data = _to_serializable(solution_data)

        def slim_problem(problem: Any) -> Any:
            if not isinstance(problem, dict):
                return problem
            return {
                key: problem.get(key)
                for key in (
                    "cost_matrix",
                    "supply",
                    "demand",
                    "source_names",
                    "dest_names",
                    "restricted_cells",
                    "num_sources",
                    "num_destinations",
                    "dummy_source_added",
                    "dummy_destination_added",
                )
                if problem.get(key) is not None
            }

        def short(text: Any, limit: int = 400) -> Any:
            if isinstance(text, str) and len(text) > limit:
                return text[:limit] + "…"
            return text

        def slim_decision(decision: Any) -> Any:
            if not isinstance(decision, dict):
                return decision
            return {
                "row": decision.get("row"),
                "col": decision.get("col"),
                "quantity": decision.get("quantity"),
                "explanation": short(decision.get("explanation")),
                "tie_break_reason": short(decision.get("tie_break_reason"), 200),
            }

        def slim_iteration(iteration: Any) -> Any:
            if not isinstance(iteration, dict):
                return iteration
            best = iteration.get("best_candidate") or {}
            return {
                "iteration": iteration.get("iteration"),
                "old_cost": iteration.get("old_cost"),
                "new_cost": iteration.get("new_cost"),
                "adjustment_quantity": iteration.get("adjustment_quantity"),
                "best_candidate": {
                    "row": best.get("row"),
                    "col": best.get("col"),
                    "loop": best.get("loop"),
                    "signs": best.get("signs"),
                    "improvement_index": best.get("improvement_index"),
                } if isinstance(best, dict) else best,
                "explanation": short(iteration.get("explanation")),
            }

        def slim_solution(solution: Any) -> Any:
            if not isinstance(solution, dict):
                return solution
            return {
                "method": solution.get("method"),
                "allocation": solution.get("allocation"),
                "total_cost": solution.get("total_cost"),
                "is_optimal": solution.get("is_optimal"),
                "explanation": short(solution.get("explanation")),
                "decisions": [slim_decision(d) for d in (solution.get("decisions") or [])],
                "iterations": [slim_iteration(i) for i in (solution.get("iterations") or [])],
                "degeneracy_info": solution.get("degeneracy_info"),
                "hit_iteration_limit": solution.get("hit_iteration_limit"),
            }

        balanced = data.get("balanced_problem")
        compact = {
            "problem_type": data.get("problem_type") or self._infer_problem_type(data),
            "problem": slim_problem(data.get("problem")),
            "final_cost": data.get("final_cost"),
            "optimized_solution": slim_solution(data.get("optimized_solution")),
            "initial_solution": slim_solution(data.get("initial_solution")),
            "result": data.get("result"),
            "verification": data.get("verification"),
            "alternative_optima_cells": data.get("alternative_optima_cells"),
            "warnings": data.get("warnings", []),
            "errors": data.get("errors", []),
            "events": data.get("events", []),
        }
        # Only include the balanced problem when it actually differs (dummy row/col).
        if isinstance(balanced, dict) and (balanced.get("dummy_source_added") or balanced.get("dummy_destination_added")):
            compact["balanced_problem"] = slim_problem(balanced)

        # Speak in the user's names, not raw coordinates.
        compact = humanize_structure(compact, mapper_from_result(data))

        text = json.dumps(compact, ensure_ascii=False, default=str, separators=(",", ":"))
        if len(text) <= self.max_trace_chars:
            return text

        # Trim events (keep first and last) until it fits.
        events = compact.get("events", []) or []
        keep = len(events)
        while keep > 0:
            keep = max(0, keep - max(1, len(events) // 5))
            head = events[: max(1, keep // 2)]
            tail = events[-max(1, keep // 2):] if keep > 1 else []
            compact["events"] = head + ([{"_trimmed": True}] if tail else []) + tail
            text = json.dumps(compact, ensure_ascii=False, default=str, separators=(",", ":"))
            if len(text) <= self.max_trace_chars:
                return text
        return text[: self.max_trace_chars]

    @staticmethod
    def _infer_problem_type(data: Dict[str, Any]) -> str:
        if data.get("initial_solution") is not None or data.get("optimized_solution") is not None:
            return "Transportation"
        if data.get("result") is not None and isinstance(data.get("result"), dict):
            if "assignments" in data["result"]:
                return "Assignment"
        return "Unknown"

    @staticmethod
    def _normalize_number(token: str) -> Optional[float]:
        token = token.replace(",", "").strip()
        try:
            return float(token)
        except ValueError:
            return None

    def check_grounding(self, text: str, trace_text: str, final_cost: Optional[float] = None) -> Dict[str, Any]:
        """Best-effort numeric grounding check.

        Extracts numbers from the generated text and verifies each appears in the
        trace (with simple formatting tolerance). This is a safety signal, not a
        hard guarantee. When ``final_cost`` is given, the generated text must also
        state that value, so the model cannot explain a different solution than
        the one the solver produced.
        """
        trace_numbers = set()
        for m in re.finditer(r"-?\d+(?:\.\d+)?", trace_text):
            val = self._normalize_number(m.group(0))
            if val is not None:
                trace_numbers.add(round(val, 6))

        missing = []
        for m in re.finditer(r"-?\d+(?:,\d{3})*(?:\.\d+)?", text):
            val = self._normalize_number(m.group(0))
            if val is None:
                continue
            if round(val, 6) not in trace_numbers:
                missing.append(m.group(0))
        # Ignore trivial small integers often used as list indices / counts.
        missing = [x for x in missing if x not in {"0", "1", "2", "3", "4", "5", "6", "7", "8", "9"}]

        missing_final_cost = False
        if final_cost is not None and not self._text_contains_number(text, final_cost):
            missing_final_cost = True

        return {
            "passed": len(missing) == 0 and not missing_final_cost,
            "ungrounded_numbers": missing[:25],
            "expected_final_cost": final_cost,
            "missing_final_cost": missing_final_cost,
        }

    @staticmethod
    def _text_contains_number(text: str, value: float) -> bool:
        for m in re.finditer(r"-?\d+(?:,\d{3})*(?:\.\d+)?", text):
            try:
                got = float(m.group(0).replace(",", ""))
            except ValueError:
                continue
            if math.isclose(got, value, rel_tol=1e-9, abs_tol=0.01):
                return True
        return False

    @staticmethod
    def _final_cost(solution_data: Dict[str, Any]) -> Optional[float]:
        """Return the cost of the final solution (optimized when available)."""
        data = _to_serializable(solution_data)
        for key in ("optimized_solution", "initial_solution"):
            sol = data.get(key)
            if isinstance(sol, dict) and sol.get("total_cost") is not None:
                try:
                    return float(sol["total_cost"])
                except (TypeError, ValueError):
                    continue
        final = data.get("final_cost")
        if final is not None:
            try:
                return float(final)
            except (TypeError, ValueError):
                return None
        return None

    # ── Prompt building ──────────────────────────────────────────────────────

    def _explain_prompt(self, trace: str, problem_type: str) -> str:
        return (
            f"Problem type: {problem_type}.\n"
            "Below is the verified solver trace. Produce a JSON object with exactly "
            "these keys:\n"
            '  "summary": a 3-6 sentence plain-language overview,\n'
            '  "key_decisions": an array of 3-8 short bullet strings explaining the '
            "most important decisions and why,\n"
            '  "optimality_reason": a short paragraph explaining why the solution is '
            "optimal (or why optimality could not be proven),\n"
            '  "step_explanations": an array of objects {"event_id": <int>, '
            '"text": "<one or two sentences>"} for the most important events only '
            "(optional, max 12).\n"
            "Return ONLY valid JSON. Do not wrap it in markdown fences.\n"
            "IMPORTANT: If `optimized_solution` is present, it is the FINAL answer; "
            "`initial_solution` is only the starting point. State the optimized "
            "solution's total cost as the final cost, and never call the initial "
            "allocation optimal.\n\n"
            f"TRACE:\n{trace}"
        )

    # ── Public API ───────────────────────────────────────────────────────────

    def generate_transportation_explanation(self, solution_data: Dict[str, Any]) -> SolutionExplanation:
        base = self.rule_engine.generate_transportation_explanation(solution_data)
        if not self.enabled:
            return base
        return self._generate_with_llm(base, solution_data, "Transportation")

    def generate_assignment_explanation(self, solution_data: Dict[str, Any]) -> SolutionExplanation:
        base = self.rule_engine.generate_assignment_explanation(solution_data)
        if not self.enabled:
            return base
        return self._generate_with_llm(base, solution_data, "Assignment")

    def _generate_with_llm(
        self,
        base: SolutionExplanation,
        solution_data: Dict[str, Any],
        problem_type: str,
    ) -> SolutionExplanation:
        trace_text = self._compact_trace(solution_data)
        prompt = self._explain_prompt(trace_text, problem_type)
        try:
            raw = self._chat(
                [
                    {"role": "system", "content": SYSTEM_PROMPT},
                    {"role": "user", "content": prompt},
                ],
                temperature=0.2,
                max_tokens=900,
            )
        except urllib.error.HTTPError as exc:
            base.engine_note = "rate_limited" if exc.code == 429 else f"http_{exc.code}"
            return base
        except Exception as exc:  # noqa: BLE001 - fall back to verified output
            base.engine_note = type(exc).__name__
            return base

        payload = self._parse_json_object(raw)
        if not isinstance(payload, dict):
            base.engine_note = "invalid_response"
            return base

        # Normalise any coordinate references the model echoed back.
        payload = humanize_structure(payload, mapper_from_result(solution_data))

        summary = payload.get("summary")
        if isinstance(summary, str) and summary.strip():
            base.summary = summary.strip()

        kd = payload.get("key_decisions")
        if isinstance(kd, list):
            cleaned = [str(x).strip() for x in kd if str(x).strip()]
            if cleaned:
                base.key_decisions = cleaned[:12]

        opt = payload.get("optimality_reason")
        if isinstance(opt, str) and opt.strip():
            base.optimality_reason = opt.strip()

        # Optional per-event overrides, keyed by event_id.
        step_exps = payload.get("step_explanations")
        if isinstance(step_exps, list):
            by_id = {}
            for item in step_exps:
                if isinstance(item, dict):
                    eid = item.get("event_id")
                    txt = item.get("text")
                    if isinstance(eid, int) and isinstance(txt, str) and txt.strip():
                        by_id[eid] = txt.strip()
            if by_id:
                for ex in base.explanations:
                    if ex.event_id in by_id:
                        ex.detailed = by_id[ex.event_id]

        # Grounding signal on the generated prose (summary + decisions + reason).
        generated = " ".join(
            [base.summary, base.optimality_reason] + list(base.key_decisions)
        )
        base.grounding = self.check_grounding(
            generated, trace_text, final_cost=self._final_cost(solution_data)
        )
        base.engine = "llm"
        return base

    @staticmethod
    def _parse_json_object(text: str) -> Optional[Dict[str, Any]]:
        if not text:
            return None
        cleaned = text.strip()
        if cleaned.startswith("```"):
            cleaned = re.sub(r"^```[a-zA-Z]*\s*", "", cleaned)
            cleaned = re.sub(r"\s*```$", "", cleaned)
        try:
            return json.loads(cleaned)
        except Exception:
            pass
        # Fallback: grab the outermost {...}
        start = cleaned.find("{")
        end = cleaned.rfind("}")
        if start != -1 and end != -1 and end > start:
            try:
                return json.loads(cleaned[start:end + 1])
            except Exception:
                return None
        return None

    def chat(
        self,
        solution_data: Dict[str, Any],
        messages: List[Dict[str, str]],
        problem_type: Optional[str] = None,
    ) -> Dict[str, Any]:
        """Interactive Q&A grounded on a solved problem trace."""
        if not self.enabled:
            return {
                "reply": (
                    "The AI explainer is not configured. Set LLM_API_KEY (and "
                    "optionally LLM_MODEL / LLM_BASE_URL) to enable interactive "
                    "explanations. The rule-based explanations remain available."
                ),
                "enabled": False,
                "grounding": None,
            }

        trace_text = self._compact_trace(solution_data)
        ptype = problem_type or self._infer_problem_type(solution_data)
        system = (
            SYSTEM_PROMPT
            + f"\nYou are discussing a {ptype} optimization solution. "
            "Answer follow-up questions about it. If asked about something the "
            "trace does not contain, say the trace does not include that "
            "information.\n\n"
            f"VERIFIED TRACE:\n{trace_text}"
        )
        convo = [{"role": "system", "content": system}]
        for m in messages[-20:]:
            role = m.get("role")
            content = m.get("content")
            if role in ("user", "assistant") and isinstance(content, str):
                convo.append({"role": role, "content": content})

        try:
            reply = self._chat(convo, temperature=0.3, max_tokens=600)
        except urllib.error.HTTPError as exc:
            if exc.code == 429:
                return {
                    "reply": (
                        "The AI provider is rate-limited right now (the free tier allows "
                        "only a limited number of tokens per minute). Wait a few seconds "
                        "and ask again — the verified explanation is still available."
                    ),
                    "enabled": True,
                    "grounding": None,
                }
            return {
                "reply": f"The AI explainer could not be reached: {exc}",
                "enabled": True,
                "grounding": None,
            }
        except Exception as exc:  # noqa: BLE001 - surface a usable message
            return {
                "reply": f"The AI explainer could not be reached: {exc}",
                "enabled": True,
                "grounding": None,
            }

        grounding = self.check_grounding(reply, trace_text)
        return {"reply": reply, "enabled": True, "grounding": grounding}
