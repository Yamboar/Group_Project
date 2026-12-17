"""
Build a grounded XAI explanation dataset from verified solver traces.

Outputs (under data/):
- xai_raw_traces.jsonl          : full verified solve traces
- xai_explain_all.jsonl          : instruction-style explanation examples
- xai_explain_train.jsonl        : train split
- xai_explain_val.jsonl          : validation split
- xai_explain_test.jsonl         : test split
- dataset_summary.json           : counts and coverage

The dataset is grounded: every input is a real solver event/trace and every
target explanation is derived from verified solver output (deterministic
rule-based explanations already produced by the engine). This can be used to
bootstrap/fine-tune a language model to verbalize solver traces. For higher
quality, manually review/paraphrase a gold subset.
"""

from __future__ import annotations

import json
import os
import random
import sys
from typing import Any, Dict, List, Tuple

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from engine.transportation.solver import TransportationSolver  # noqa: E402
from engine.transportation.models import TransportationMethod  # noqa: E402
from engine.assignment.solver import AssignmentSolver  # noqa: E402
from engine.assignment.models import AssignmentProblemType  # noqa: E402
from xai.explanation_engine import ExplanationEngine  # noqa: E402
from backend.serializers import _to_serializable  # noqa: E402


RNG = random.Random(42)

METHODS = [
    TransportationMethod.NORTH_WEST,
    TransportationMethod.LEAST_COST,
    TransportationMethod.VOGEL,
]


def _rand_matrix(m: int, n: int, lo: int = 1, hi: int = 20) -> List[List[float]]:
    return [[float(RNG.randint(lo, hi)) for _ in range(n)] for _ in range(m)]


def _rand_vector(k: int, lo: int = 5, hi: int = 40) -> List[float]:
    return [float(RNG.randint(lo, hi)) for _ in range(k)]


def _maybe_restricted(m: int, n: int, prob: float = 0.15) -> List[List[int]]:
    cells = []
    for i in range(m):
        for j in range(n):
            if RNG.random() < prob:
                cells.append([i, j])
    # avoid making everything restricted
    if len(cells) >= m * n - 1:
        cells = cells[: max(0, m * n - 2)]
    return cells


def gen_transportation_cases(num_cases: int) -> List[Dict[str, Any]]:
    cases = []
    for idx in range(num_cases):
        m = RNG.randint(2, 5)
        n = RNG.randint(2, 5)
        cost = _rand_matrix(m, n)
        supply = _rand_vector(m)
        demand = _rand_vector(n)
        # make some balanced
        mode = RNG.choice(["balanced", "supply_heavy", "demand_heavy", "random"])
        if mode == "balanced":
            total = sum(supply)
            # distribute demand to match total
            demand = [float(RNG.randint(1, 10)) for _ in range(n)]
            s = sum(demand)
            if s == 0:
                demand[0] = total
                s = total
            factor = total / s
            demand = [max(1.0, round(d * factor)) for d in demand]
            diff = int(round(sum(supply) - sum(demand)))
            demand[-1] = max(1.0, demand[-1] + diff)
        elif mode == "supply_heavy":
            supply = [x + RNG.randint(5, 20) for x in supply]
        elif mode == "demand_heavy":
            demand = [x + RNG.randint(5, 20) for x in demand]

        restricted = _maybe_restricted(m, n, prob=0.08) if RNG.random() < 0.35 else []
        method = METHODS[idx % len(METHODS)]
        optimize = RNG.random() < 0.8
        cases.append({
            "case_id": f"tp_{idx:05d}",
            "problem_type": "transportation",
            "input": {
                "cost_matrix": cost,
                "supply": supply,
                "demand": demand,
                "method": method,
                "optimize": optimize,
                "restricted_cells": restricted,
                "source_names": [f"S{i+1}" for i in range(m)],
                "dest_names": [f"D{j+1}" for j in range(n)],
            },
        })
    # add curated edge cases
    cases.extend([
        {
            "case_id": "tp_edge_balanced_3x3",
            "problem_type": "transportation",
            "input": {
                "cost_matrix": [[2, 3, 1], [5, 4, 8], [5, 6, 8]],
                "supply": [20.0, 15.0, 40.0],
                "demand": [20.0, 10.0, 45.0],
                "method": TransportationMethod.VOGEL,
                "optimize": True,
                "restricted_cells": [],
                "source_names": ["S1", "S2", "S3"],
                "dest_names": ["D1", "D2", "D3"],
            },
        },
        {
            "case_id": "tp_edge_degenerate",
            "problem_type": "transportation",
            "input": {
                "cost_matrix": [[8, 6, 10], [9, 12, 13], [14, 9, 16]],
                "supply": [20.0, 30.0, 50.0],
                "demand": [30.0, 40.0, 30.0],
                "method": TransportationMethod.NORTH_WEST,
                "optimize": True,
                "restricted_cells": [],
                "source_names": ["S1", "S2", "S3"],
                "dest_names": ["D1", "D2", "D3"],
            },
        },
        {
            "case_id": "tp_edge_restricted",
            "problem_type": "transportation",
            "input": {
                "cost_matrix": [[3, 1, 7, 4], [2, 6, 5, 9], [8, 3, 3, 2]],
                "supply": [30.0, 50.0, 20.0],
                "demand": [20.0, 40.0, 30.0, 10.0],
                "method": TransportationMethod.LEAST_COST,
                "optimize": True,
                "restricted_cells": [[0, 1], [1, 3]],
                "source_names": ["S1", "S2", "S3"],
                "dest_names": ["D1", "D2", "D3", "D4"],
            },
        },
    ])
    return cases


def gen_assignment_cases(num_cases: int) -> List[Dict[str, Any]]:
    cases = []
    for idx in range(num_cases):
        m = RNG.randint(2, 5)
        n = RNG.randint(2, 5)
        cost = _rand_matrix(m, n, lo=1, hi=25)
        ptype = RNG.choice([AssignmentProblemType.MINIMIZATION, AssignmentProblemType.MAXIMIZATION])
        restricted = _maybe_restricted(m, n, prob=0.08) if RNG.random() < 0.25 else []
        # ensure not fully blocking a row/col (simple heuristic)
        restricted = [c for c in restricted if sum(1 for x in restricted if x[0] == c[0]) < n - 1 and sum(1 for x in restricted if x[1] == c[1]) < m - 1]
        cases.append({
            "case_id": f"ap_{idx:05d}",
            "problem_type": "assignment",
            "input": {
                "cost_matrix": cost,
                "row_names": [f"W{i+1}" for i in range(m)],
                "col_names": [f"J{j+1}" for j in range(n)],
                "problem_type": ptype,
                "restricted_cells": restricted,
            },
        })
    cases.extend([
        {
            "case_id": "ap_edge_min_3x3",
            "problem_type": "assignment",
            "input": {
                "cost_matrix": [[9, 2, 7], [6, 4, 3], [5, 8, 1]],
                "row_names": ["W1", "W2", "W3"],
                "col_names": ["J1", "J2", "J3"],
                "problem_type": AssignmentProblemType.MINIMIZATION,
                "restricted_cells": [],
            },
        },
        {
            "case_id": "ap_edge_max_3x3",
            "problem_type": "assignment",
            "input": {
                "cost_matrix": [[9, 2, 7], [6, 4, 3], [5, 8, 1]],
                "row_names": ["W1", "W2", "W3"],
                "col_names": ["J1", "J2", "J3"],
                "problem_type": AssignmentProblemType.MAXIMIZATION,
                "restricted_cells": [],
            },
        },
        {
            "case_id": "ap_edge_rectangular",
            "problem_type": "assignment",
            "input": {
                "cost_matrix": [[10, 5, 13, 15], [3, 9, 18, 3], [10, 7, 2, 2]],
                "row_names": ["W1", "W2", "W3"],
                "col_names": ["J1", "J2", "J3", "J4"],
                "problem_type": AssignmentProblemType.MINIMIZATION,
                "restricted_cells": [],
            },
        },
    ])
    return cases


def solve_case(case: Dict[str, Any], tp_solver: TransportationSolver, ap_solver: AssignmentSolver) -> Dict[str, Any]:
    inp = case["input"]
    if case["problem_type"] == "transportation":
        result = tp_solver.solve(
            cost_matrix=inp["cost_matrix"],
            supply=inp["supply"],
            demand=inp["demand"],
            method=inp["method"],
            source_names=inp.get("source_names"),
            dest_names=inp.get("dest_names"),
            optimize=inp.get("optimize", True),
            restricted_cells=inp.get("restricted_cells"),
        )
    else:
        result = ap_solver.solve(
            cost_matrix=inp["cost_matrix"],
            row_names=inp.get("row_names"),
            col_names=inp.get("col_names"),
            problem_type=inp["problem_type"],
            restricted_cells=inp.get("restricted_cells"),
        )
    return _to_serializable(result)


def _event_text(event: Dict[str, Any], level: str) -> str:
    if level == "concise":
        return event.get("concise") or event.get("explanation") or ""
    if level == "technical":
        return event.get("technical") or event.get("explanation") or ""
    return event.get("detailed") or event.get("explanation") or ""


def make_examples(case: Dict[str, Any], result: Dict[str, Any], xai: ExplanationEngine) -> List[Dict[str, Any]]:
    examples: List[Dict[str, Any]] = []
    events = result.get("events", []) or []
    problem_type = case["problem_type"]
    algo = None
    if problem_type == "transportation":
        init = result.get("initial_solution") or {}
        method = init.get("method")
        algo = method if isinstance(method, str) else case["input"]["method"].value
    else:
        algo = "Hungarian Method"

    # Per-event explanation examples
    for i, evt in enumerate(events):
        op = evt.get("operation", "unknown")
        for level in ("concise", "detailed", "technical"):
            target = _event_text(evt, level)
            if not target:
                continue
            examples.append({
                "id": f"{case['case_id']}_evt{i}_{level}",
                "task": "explain_event",
                "problem_type": problem_type,
                "algorithm": algo,
                "level": level,
                "instruction": (
                    f"Explain this {problem_type} optimization step in a {level} way. "
                    "Use only the provided trace values; do not invent numbers."
                ),
                "input": {
                    "case_id": case["case_id"],
                    "problem_input": _to_serializable(case["input"]),
                    "event_index": i,
                    "event": evt,
                },
                "output": target,
            })

    # Why-question examples
    why_questions = ["selected", "rejected", "stopped", "optimal", "dummy", "epsilon", "alternative", "what_if"]
    for i, evt in enumerate(events):
        for q in why_questions:
            ans = xai.answer_why(events, i, q)
            # skip generic/no-detail answers
            if not ans or ans in ("Invalid step index.", "No detail available for this question."):
                continue
            # avoid trivial echoes for unrelated ops
            if q in ("selected", "rejected", "loop", "what_if") and not any(k in evt for k in ("why_selected", "why_rejected", "loop", "loop_display", "what_if")):
                continue
            if q in ("dummy",) and evt.get("operation") != "balancing" and evt.get("type") != "balancing":
                continue
            if q in ("epsilon",) and evt.get("operation") != "degeneracy":
                continue
            examples.append({
                "id": f"{case['case_id']}_why{i}_{q}",
                "task": "answer_why",
                "problem_type": problem_type,
                "algorithm": algo,
                "question": q,
                "instruction": (
                    f"Answer the why-question '{q}' for this {problem_type} step using only the trace."
                ),
                "input": {
                    "case_id": case["case_id"],
                    "problem_input": _to_serializable(case["input"]),
                    "event_index": i,
                    "question": q,
                    "event": evt,
                },
                "output": ans,
            })

    # Summary example
    if problem_type == "transportation":
        expl = xai.generate_transportation_explanation(result)
    else:
        expl = xai.generate_assignment_explanation(result)
    expl_d = _to_serializable(expl)
    if expl_d.get("summary"):
        examples.append({
            "id": f"{case['case_id']}_summary",
            "task": "summarize_solution",
            "problem_type": problem_type,
            "algorithm": algo,
            "instruction": "Summarize the solved optimization problem using only the provided trace/result.",
            "input": {
                "case_id": case["case_id"],
                "problem_input": _to_serializable(case["input"]),
                "final_cost": result.get("final_cost"),
                "is_optimal": (result.get("optimized_solution") or {}).get("is_optimal") if problem_type == "transportation" else (result.get("result") or {}).get("is_optimal"),
                "verification": result.get("verification"),
                "events": events,
            },
            "output": expl_d["summary"],
        })
    if expl_d.get("optimality_reason"):
        examples.append({
            "id": f"{case['case_id']}_optimality",
            "task": "explain_optimality",
            "problem_type": problem_type,
            "algorithm": algo,
            "instruction": "Explain why the solution is optimal (or not) using only the provided trace/result.",
            "input": {
                "case_id": case["case_id"],
                "problem_input": _to_serializable(case["input"]),
                "final_cost": result.get("final_cost"),
                "verification": result.get("verification"),
                "events": events,
            },
            "output": expl_d["optimality_reason"],
        })

    return examples


def write_jsonl(path: str, rows: List[Dict[str, Any]]) -> None:
    with open(path, "w", encoding="utf-8") as f:
        for row in rows:
            f.write(json.dumps(row, ensure_ascii=False) + "\n")


def main() -> None:
    num_tp = int(os.environ.get("XAI_DATA_TP", "120"))
    num_ap = int(os.environ.get("XAI_DATA_AP", "120"))
    out_dir = os.path.join(ROOT, "data")
    os.makedirs(out_dir, exist_ok=True)

    tp_solver = TransportationSolver()
    ap_solver = AssignmentSolver()
    xai = ExplanationEngine()

    cases = gen_transportation_cases(num_tp) + gen_assignment_cases(num_ap)
    raw_traces = []
    all_examples: List[Dict[str, Any]] = []
    failures = []

    for case in cases:
        try:
            result = solve_case(case, tp_solver, ap_solver)
        except Exception as e:
            failures.append({"case_id": case["case_id"], "error": str(e)})
            continue
        if not result.get("success"):
            failures.append({"case_id": case["case_id"], "error": result.get("errors")})
            continue
        verification = result.get("verification") or {}
        if verification and not verification.get("passed", True):
            # keep trace but mark; skip for training
            failures.append({"case_id": case["case_id"], "error": "verification_failed", "issues": verification.get("issues")})
            continue

        raw_traces.append({
            "case_id": case["case_id"],
            "problem_type": case["problem_type"],
            "input": _to_serializable(case["input"]),
            "result": result,
        })
        all_examples.extend(make_examples(case, result, xai))

    # deterministic split by case_id
    by_case: Dict[str, List[Dict[str, Any]]] = {}
    for ex in all_examples:
        by_case.setdefault(ex["input"]["case_id"], []).append(ex)
    case_ids = sorted(by_case.keys())
    RNG.shuffle(case_ids)
    n = len(case_ids)
    n_train = int(n * 0.8)
    n_val = int(n * 0.1)
    train_ids = set(case_ids[:n_train])
    val_ids = set(case_ids[n_train:n_train + n_val])
    test_ids = set(case_ids[n_train + n_val:])

    train, val, test = [], [], []
    for cid in case_ids:
        bucket = train if cid in train_ids else val if cid in val_ids else test
        bucket.extend(by_case[cid])

    write_jsonl(os.path.join(out_dir, "xai_raw_traces.jsonl"), raw_traces)
    write_jsonl(os.path.join(out_dir, "xai_explain_all.jsonl"), all_examples)
    write_jsonl(os.path.join(out_dir, "xai_explain_train.jsonl"), train)
    write_jsonl(os.path.join(out_dir, "xai_explain_val.jsonl"), val)
    write_jsonl(os.path.join(out_dir, "xai_explain_test.jsonl"), test)

    summary = {
        "num_cases": len(cases),
        "num_verified_traces": len(raw_traces),
        "num_failed_or_unverified": len(failures),
        "num_examples_total": len(all_examples),
        "num_train": len(train),
        "num_val": len(val),
        "num_test": len(test),
        "by_problem_type": {
            "transportation": sum(1 for r in raw_traces if r["problem_type"] == "transportation"),
            "assignment": sum(1 for r in raw_traces if r["problem_type"] == "assignment"),
        },
        "by_task": {},
        "failures_sample": failures[:20],
    }
    for ex in all_examples:
        summary["by_task"][ex["task"]] = summary["by_task"].get(ex["task"], 0) + 1

    with open(os.path.join(out_dir, "dataset_summary.json"), "w", encoding="utf-8") as f:
        json.dump(summary, f, indent=2, ensure_ascii=False)

    print(json.dumps(summary, indent=2))


if __name__ == "__main__":
    main()
