from typing import List, Dict, Any, Optional
from xai.events import (
    SolutionEvent,
    Explanation,
    SolutionExplanation,
    ExplanationLevel,
    ExplanationCategory,
)


class ExplanationEngine:
    """
    Generates human-readable explanations from the structured event logs
    produced by the transportation and assignment engine solvers.

    The engine itself performs all mathematical decisions; this class reads
    the verified event records and produces Concise, Detailed, and Technical
    explanations at three distinct levels.

    It answers questions such as:
    - "Why was this cell selected?"
    - "Why was a dummy added?"
    - "Why did the algorithm continue / stop?"
    - "Why is the solution optimal?"
    - "What would happen if another option had been chosen?"
    - "Why was ε introduced?"
    - "Why does an alternative optimum exist?"
    """

    def __init__(self) -> None:
        self.event_counter = 0

    # ── Internal helpers ─────────────────────────────────────────────────────

    def _next_id(self) -> int:
        self.event_counter += 1
        return self.event_counter

    def _category_for_op(self, op: str, is_transport: bool = True) -> ExplanationCategory:
        if op in ("balancing",):
            return ExplanationCategory.BALANCING
        if op in ("allocation", "skip_prohibited"):
            return ExplanationCategory.ALLOCATION
        if op in (
            "start_optimization", "iteration", "optimality_reached",
            "cover_zeros", "matrix_adjustment", "no_progress", "cycle_detected",
            "degeneracy", "degeneracy_reported",
        ):
            return ExplanationCategory.OPTIMIZATION
        if op in ("complete", "final_assignment"):
            return ExplanationCategory.COMPLETE
        if op in ("validation_failed",):
            return ExplanationCategory.VALIDATION
        if op in ("row_reduction", "column_reduction"):
            return ExplanationCategory.ALLOCATION
        return ExplanationCategory.ALLOCATION

    def _evt_text(self, evt: Dict[str, Any], level: str) -> str:
        """Return the appropriate level of explanation text from an event dict."""
        if level == "concise":
            return evt.get("concise") or evt.get("explanation", "")
        if level == "technical":
            return evt.get("technical") or evt.get("explanation", "")
        return evt.get("detailed") or evt.get("explanation", "")

    def _make_explanation(
        self,
        event_id: int,
        evt: Dict[str, Any],
    ) -> Explanation:
        return Explanation(
            event_id=event_id,
            level=ExplanationLevel.DETAILED,
            concise=self._evt_text(evt, "concise"),
            detailed=self._evt_text(evt, "detailed"),
            technical=self._evt_text(evt, "technical"),
        )

    def _make_event(
        self,
        evt: Dict[str, Any],
        algo_name: str,
        category: ExplanationCategory,
    ) -> SolutionEvent:
        eid = self._next_id()
        return SolutionEvent(
            event_id=eid,
            algorithm=algo_name,
            iteration=evt.get("iteration", 0),
            operation=evt.get("operation", ""),
            category=category,
            cell=evt.get("cell"),
            quantity=evt.get("quantity"),
            cost_per_unit=evt.get("cost_per_unit"),
            total_cell_cost=evt.get("total_cell_cost"),
            improvement_index=evt.get("improvement_index"),
            adjustment_quantity=evt.get("adjustment_quantity"),
            old_cost=evt.get("old_cost"),
            new_cost=evt.get("new_cost"),
            metadata=evt,
        )

    # ── Transportation explanations ──────────────────────────────────────────

    @staticmethod
    def _name_list(data: Dict[str, Any], kind: str, indices: Any) -> str:
        """Render 1-based source/destination indices using their labels."""
        key = "source_names" if kind == "source" else "dest_names"
        names: List[str] = []
        for container in (data.get("balanced_problem"), data.get("problem")):
            if container is None:
                continue
            if isinstance(container, dict):
                names = [str(v) for v in (container.get(key) or [])]
            else:
                names = [str(v) for v in (getattr(container, key, None) or [])]
            if names:
                break
        rendered: List[str] = []
        for raw in indices or []:
            try:
                i = int(raw)
            except (TypeError, ValueError):
                rendered.append(str(raw))
                continue
            rendered.append(names[i - 1] if 1 <= i <= len(names) else str(raw))
        return ", ".join(rendered)

    def _objective_summary(self, data: Dict[str, Any]) -> str:
        """Build a plain-language sentence from the objective-selection trail."""
        obj = data.get("objective_selection")
        if not obj:
            return ""
        direction = obj.get("resolved_direction")
        intent = obj.get("intent")
        vt = (obj.get("value_type") or "").strip().lower()
        recommended = obj.get("recommended")
        overridden = obj.get("overridden")

        if vt == "other":
            value_word = (obj.get("other_description") or "").strip() or "objective value"
        elif vt and vt != "none":
            value_word = vt
        else:
            value_word = "objective value"
        verb = "maximise" if direction == "maximise" else "minimise"

        explainer = "The problem was solved to "
        sentence = f"{explainer}{verb} the total {value_word}."

        if obj.get("source") == "default":
            return (
                "No objective was specified, so the problem was solved as a "
                "minimisation."
            )
        if overridden:
            return (
                f"You chose to {intent} the total {value_word}, overriding the "
                f"recommended '{recommended}'. The problem was solved to {verb} "
                f"the total {value_word}."
            )
        if obj.get("confirmed"):
            return sentence + (
                f" This confirmed the recommended '{recommended}' objective."
            )
        return sentence

    def generate_transportation_explanation(
        self,
        solution_data: Dict[str, Any],
    ) -> SolutionExplanation:
        """
        Generate a three-level SolutionExplanation for a transportation solution.

        Covers: balancing, initial solution (NW/LC/Vogel), degeneracy handling,
        Stepping Stone optimization, optimality, alternative optima, what-if.
        """
        events_raw: List[Dict[str, Any]] = solution_data.get("events", [])

        # Determine algorithm name from initial solution.
        initial = solution_data.get("initial_solution")
        if initial and hasattr(initial, "method"):
            algo_name = initial.method.value
        elif isinstance(initial, dict) and "method" in initial:
            algo_name = str(initial["method"])
        else:
            algo_name = "Transportation Algorithm"

        self.event_counter = 0
        events: List[SolutionEvent] = []
        explanations: List[Explanation] = []

        for evt in events_raw:
            op = evt.get("operation", "")
            # Also handle the "type" key used by balancing events.
            if evt.get("type") == "balancing":
                op = "balancing"
                evt = dict(evt, operation="balancing")

            category = self._category_for_op(op, is_transport=True)
            se = self._make_event(evt, algo_name, category)
            ex = self._make_explanation(se.event_id, evt)
            events.append(se)
            explanations.append(ex)

        summary = self._transportation_summary(solution_data, algo_name)
        key_decisions = self._transportation_key_decisions(solution_data, algo_name)
        optimality_reason = self._transportation_optimality_reason(solution_data)

        return SolutionExplanation(
            algorithm=algo_name,
            problem_type="Transportation",
            events=events,
            explanations=explanations,
            summary=summary,
            key_decisions=key_decisions,
            optimality_reason=optimality_reason,
            business_report=self._transportation_business_report(solution_data, algo_name),
        )

    def _transportation_summary(
        self, data: Dict[str, Any], algo_name: str
    ) -> str:
        parts: List[str] = []

        # Objective-selection trail.
        obj_line = self._objective_summary(data)
        if obj_line:
            parts.append(obj_line)

        # Balancing.
        balancing = data.get("balancing", {})
        if balancing:
            if balancing.get("dummy_source_added"):
                parts.append("A dummy source was added to balance the problem.")
            elif balancing.get("dummy_destination_added"):
                parts.append("A dummy destination was added to balance the problem.")
            else:
                parts.append("Problem was already balanced.")

        # Initial solution.
        initial = data.get("initial_solution")
        if initial:
            cost = (
                initial.total_cost if hasattr(initial, "total_cost")
                else initial.get("total_cost", "?")
            )
            deg = (
                initial.degeneracy_info.detected
                if hasattr(initial, "degeneracy_info") and initial.degeneracy_info
                else False
            )
            parts.append(
                f"Initial solution ({algo_name}): cost = {cost}."
                + (" [degenerate — ε applied]" if deg else "")
            )

        if data.get("zero_supply_sources"):
            parts.append(
                "Source(s) with zero supply "
                f"{self._name_list(data, 'source', data['zero_supply_sources'])} "
                "were treated as dummy and received no allocation."
            )
        if data.get("zero_demand_destinations"):
            parts.append(
                "Destination(s) with zero demand "
                f"{self._name_list(data, 'dest', data['zero_demand_destinations'])} "
                "were treated as dummy and received no allocation."
            )

        # Optimized solution.
        optimized = data.get("optimized_solution")
        if optimized:
            cost = (
                optimized.total_cost if hasattr(optimized, "total_cost")
                else optimized.get("total_cost", "?")
            )
            is_opt = (
                optimized.is_optimal if hasattr(optimized, "is_optimal")
                else optimized.get("is_optimal", False)
            )
            hit_lim = (
                optimized.hit_iteration_limit
                if hasattr(optimized, "hit_iteration_limit")
                else False
            )
            has_alt = (
                optimized.has_alternative_optima
                if hasattr(optimized, "has_alternative_optima")
                else False
            )
            iters = (
                len(optimized.iterations) if hasattr(optimized, "iterations")
                else "?"
            )
            parts.append(
                f"After {iters} Stepping Stone iteration(s): cost = {cost}."
            )
            n_deg_pivots = (
                optimized.degenerate_pivot_count
                if hasattr(optimized, "degenerate_pivot_count")
                else 0
            )
            if n_deg_pivots:
                parts.append(
                    f"{n_deg_pivots} pivot(s) were degenerate and handled with an "
                    "ε-perturbation (a valid basis was always maintained)."
                )
            if is_opt:
                parts.append("Solution is optimal (no negative improvement indices).")
            elif hit_lim:
                parts.append(
                    "Iteration limit reached; solution may not be globally optimal."
                )
            if has_alt:
                alt = (
                    optimized.alternative_optima_cells
                    if hasattr(optimized, "alternative_optima_cells")
                    else []
                )
                parts.append(
                    f"Alternative optimal solutions exist at cells "
                    f"{[[r+1,c+1] for r,c in alt]}."
                )
        else:
            if initial:
                cost = (
                    initial.total_cost if hasattr(initial, "total_cost")
                    else initial.get("total_cost", "?")
                )
                parts.append(f"No Stepping Stone optimization applied. Final cost = {cost}.")

        return " ".join(parts)

    def _transportation_key_decisions(
        self, data: Dict[str, Any], algo_name: str
    ) -> List[str]:
        decisions: List[str] = []
        initial = data.get("initial_solution")
        if initial and hasattr(initial, "decisions"):
            for d in initial.decisions[:5]:
                line = d.explanation[:200] if d.explanation else ""
                if d.tie_broken and d.tie_break_reason:
                    line += f" [Tie: {d.tie_break_reason[:100]}]"
                decisions.append(line)
            rem = len(initial.decisions) - 5
            if rem > 0:
                decisions.append(f"…and {rem} more allocation decision(s).")

        optimized = data.get("optimized_solution")
        if optimized and hasattr(optimized, "iterations"):
            for it in optimized.iterations[:3]:
                decisions.append(it.explanation[:200])
            rem = len(optimized.iterations) - 3
            if rem > 0:
                decisions.append(f"…and {rem} more Stepping Stone iteration(s).")

        return decisions

    def _transportation_optimality_reason(self, data: Dict[str, Any]) -> str:
        optimized = data.get("optimized_solution")
        if optimized is None:
            return "Stepping Stone optimization was not applied."
        if hasattr(optimized, "explanation"):
            return optimized.explanation
        if isinstance(optimized, dict):
            return optimized.get("explanation", "")
        return "Optimality status unknown."

    # ── Assignment explanations ──────────────────────────────────────────────

    def generate_assignment_explanation(
        self,
        solution_data: Dict[str, Any],
    ) -> SolutionExplanation:
        """
        Generate a three-level SolutionExplanation for an assignment solution.

        Covers: balancing (dummy rows/cols), row/column reduction, zero covering,
        matrix adjustment, final assignment, alternative optima.
        """
        events_raw: List[Dict[str, Any]] = solution_data.get("events", [])
        algo_name = "Hungarian Method"

        self.event_counter = 0
        events: List[SolutionEvent] = []
        explanations: List[Explanation] = []

        for evt in events_raw:
            op = evt.get("operation", "")
            category = self._category_for_op(op, is_transport=False)
            se = self._make_event(evt, algo_name, category)
            ex = self._make_explanation(se.event_id, evt)
            events.append(se)
            explanations.append(ex)

        summary = self._assignment_summary(solution_data)
        key_decisions = self._assignment_key_decisions(solution_data)
        optimality_reason = self._assignment_optimality_reason(solution_data)

        return SolutionExplanation(
            algorithm=algo_name,
            problem_type="Assignment",
            events=events,
            explanations=explanations,
            summary=summary,
            key_decisions=key_decisions,
            optimality_reason=optimality_reason,
            business_report=self._assignment_business_report(solution_data),
        )

    def _assignment_summary(self, data: Dict[str, Any]) -> str:
        parts: List[str] = []
        result = data.get("result")
        if not result:
            return "No assignment result available."

        obj_line = self._objective_summary(data)
        if obj_line:
            parts.append(obj_line)

        problem = data.get("problem")
        ptype = (
            problem.problem_type.value
            if problem and hasattr(problem, "problem_type")
            else "Minimization"
        )
        cost = (
            result.total_cost if hasattr(result, "total_cost")
            else result.get("total_cost", "?")
        )
        parts.append(
            f"Hungarian Method solved a {ptype.lower()} assignment problem. "
            f"Optimal {'cost' if 'min' in ptype.lower() else 'profit'} = {cost}."
        )

        real = [
            a for a in (
                result.assignments if hasattr(result, "assignments")
                else result.get("assignments", [])
            )
            if not a.get("is_dummy", False)
        ]
        pairs = ", ".join(
            f"{a['row_name']} → {a['col_name']}"
            for a in real
        )
        if pairs:
            parts.append(f"Assignments: {pairs}.")

        has_alt = (
            result.has_alternative_optima
            if hasattr(result, "has_alternative_optima")
            else False
        )
        if has_alt:
            alt = (
                result.alternative_assignment_cells
                if hasattr(result, "alternative_assignment_cells")
                else []
            )
            n_plans = getattr(result, "number_of_optimal_assignments", 0) or 0
            exact = getattr(result, "optimal_assignments_count_exact", True)
            prefix = "There are" if exact else "There are at least"
            plan_word = "plan" if n_plans == 1 else "plans"
            parts.append(
                f"{prefix} {n_plans} different optimal assignment {plan_word}. "
                f"Alternative optimal assignment(s) possible at cells "
                f"{[[r+1,c+1] for r,c in alt]}."
            )

        restricted = data.get("problem")
        if restricted and hasattr(restricted, "prohibited_assignments"):
            n_rest = len(restricted.prohibited_assignments)
            if n_rest:
                parts.append(f"{n_rest} cell(s) were marked as Restricted (forbidden).")

        return " ".join(parts)


    # ?? Business reports (deterministic, from actual solver results) ????????

    def _transportation_business_report(self, data: Dict[str, Any], algo_name: str) -> Dict[str, Any]:
        initial = data.get("initial_solution")
        optimized = data.get("optimized_solution")
        problem = data.get("balanced_problem") or data.get("problem")
        balancing = data.get("balancing", {}) or {}
        verification = data.get("verification", {}) or {}

        src_names = list(getattr(problem, "source_names", None) or (problem.get("source_names", []) if isinstance(problem, dict) else []))
        dst_names = list(getattr(problem, "dest_names", None) or (problem.get("dest_names", []) if isinstance(problem, dict) else []))
        supply = list(getattr(problem, "supply", None) or (problem.get("supply", []) if isinstance(problem, dict) else []))
        demand = list(getattr(problem, "demand", None) or (problem.get("demand", []) if isinstance(problem, dict) else []))
        cost_matrix = getattr(problem, "cost_matrix", None) or (problem.get("cost_matrix", []) if isinstance(problem, dict) else [])

        def name_src(i): return src_names[i] if i < len(src_names) else f"Source {i+1}"
        def name_dst(j): return dst_names[j] if j < len(dst_names) else f"Destination {j+1}"
        def is_dummy(name): return "dummy" in str(name).lower()

        alloc = None
        if optimized is not None and getattr(optimized, "allocation", None) is not None:
            alloc = optimized.allocation
        elif initial is not None and getattr(initial, "allocation", None) is not None:
            alloc = initial.allocation

        init_cost = float(getattr(initial, "total_cost", 0) or 0)
        final_cost = float(data.get("final_cost", init_cost) or init_cost)
        optimized_applied = optimized is not None
        improvement = init_cost - final_cost if optimized_applied else 0.0
        pct = (improvement / init_cost * 100.0) if init_cost else 0.0

        allocations = []
        unmet = []
        unused = []
        if alloc:
            for i, row in enumerate(alloc):
                for j, qty in enumerate(row):
                    q = float(qty or 0)
                    if q <= 1e-9:
                        continue
                    src, dst = name_src(i), name_dst(j)
                    unit_cost = None
                    try:
                        unit_cost = float(cost_matrix[i][j])
                    except Exception:
                        unit_cost = None
                    line_cost = (unit_cost * q) if unit_cost is not None else None
                    entry = {
                        "from": src, "to": dst, "quantity": q,
                        "unit_cost": unit_cost, "line_cost": line_cost,
                        "is_dummy": is_dummy(src) or is_dummy(dst),
                    }
                    allocations.append(entry)
                    if is_dummy(src) and not is_dummy(dst):
                        unmet.append({"location": dst, "quantity": q})
                    if is_dummy(dst) and not is_dummy(src):
                        unused.append({"location": src, "quantity": q})

        real_allocs = [a for a in allocations if not a["is_dummy"]]
        dummy_allocs = [a for a in allocations if a["is_dummy"]]

        objective = data.get("objective_selection") or {}
        vt = (objective.get("value_type") or "").strip().lower()
        if vt == "other":
            vt_label = (objective.get("other_description") or "value").strip() or "value"
        elif vt and vt != "none":
            vt_label = vt
        else:
            vt_label = "cost"
        direction = objective.get("resolved_direction") or objective.get("intent") or "minimise"
        dir_word = "lowest" if direction == "minimise" else "highest"

        # Executive summary
        if real_allocs:
            route_bits = [f"{a['quantity']:g} units from {a['from']} to {a['to']}" for a in real_allocs]
            plan_text = "; ".join(route_bits)
        else:
            plan_text = "no real shipments were required"
        summary = (
            f"Recommended plan: {plan_text}. "
            f"Based on the {vt_label} figures you provided, this plan gives a total {vt_label} of {final_cost:g}."
        )
        if optimized_applied and improvement > 1e-9:
            summary += f" Compared with the starting plan ({init_cost:g}), this saves {improvement:g} ({pct:.1f}%)."
        elif optimized_applied and getattr(optimized, "is_optimal", False):
            summary += " The starting plan was already the best option, so no further improvement was needed."
        elif optimized_applied:
            summary += " The lowest total was not confirmed by the improvement check."
        else:
            summary += " No improvement check was run."

        # Why this plan — management language only; algorithm names belong in
        # the Steps tab, not in the business report.
        reasons = []
        reasons.append(
            "The plan was checked against your supply and demand limits so every allocation meets the stated requirements."
        )
        if optimized_applied:
            if improvement > 1e-9:
                reasons.append(
                    f"The system compared alternative distributions and applied an improving adjustment, reducing the total from {init_cost:g} to {final_cost:g}."
                )
            if getattr(optimized, "is_optimal", False):
                reasons.append(
                    "A final comparison of alternative distributions found no lower total, which confirms this plan is the best among the options checked."
                )
            else:
                reasons.append(
                    "A final comparison did not confirm that this is the lowest-total arrangement for the figures provided."
                )
        else:
            reasons.append("No improvement check was run; the result shown is the starting plan produced from the figures provided.")
        if dummy_allocs:
            reasons.append("Some rows/columns were added only to balance supply and demand; they are shown separately and do not represent real shipments.")

        # Practical meaning
        meaning = []
        for a in real_allocs:
            if a["unit_cost"] is not None:
                meaning.append(
                    f"{a['from']} should supply {a['to']} with {a['quantity']:g} units at {a['unit_cost']:g} per unit (line total {a['line_cost']:g})."
                )
            else:
                meaning.append(f"{a['from']} should supply {a['to']} with {a['quantity']:g} units.")
        if unmet:
            meaning.append("Unmet demand (no real supply available): " + ", ".join(f"{u['location']} short by {u['quantity']:g}" for u in unmet) + ".")
        if unused:
            meaning.append("Unused supply: " + ", ".join(f"{u['location']} has {u['quantity']:g} unallocated" for u in unused) + ".")

        supply_total = sum(float(x or 0) for x in supply)
        demand_total = sum(float(x or 0) for x in demand)

        # Key findings / business meaning
        key_findings = [
            f"Recommended total {vt_label}: {final_cost:g}"
            + (f" ({dir_word} among the options checked)." if optimized_applied and getattr(optimized, "is_optimal", False) else " (lowest total not confirmed)."),
            f"Initial plan total: {init_cost:g}" + (f"; improvement: {improvement:g} ({pct:.1f}%)." if optimized_applied and improvement > 1e-9 else ("; no cheaper/better adjustment found." if optimized_applied else ".")),
            f"Supply total: {supply_total:g}; demand total: {demand_total:g}.",
        ]
        if not unmet and not unused:
            key_findings.append("All available supply and demand in the entered problem are fully allocated.")
        if unmet:
            key_findings.append("Some demand cannot be met with real supply (shown as dummy-supply allocations).")
        if unused:
            key_findings.append("Some supply remains unused (shown as dummy-destination allocations).")

        # Assumptions / limitations
        limitations = [
            f"This recommendation is based only on the {vt_label} figures, supply quantities, and demand requirements you entered.",
            "It does not account for delivery time, vehicle capacity limits beyond the totals entered, fuel, risk, or service quality unless those were included in the numbers provided.",
        ]
        if not verification.get("passed", True):
            limitations.append("Verification reported an issue; review the result before acting on it.")
        if not optimized_applied:
            limitations.append("An improvement check was not completed, so the lowest total was not verified.")

        return {
            "headline": f"Lowest-total-{vt_label} distribution plan" if direction == "minimise" else f"Highest-total-{vt_label} distribution plan",
            "executive_summary": summary,
            "key_findings": key_findings,
            "recommended_plan": real_allocs,
            "dummy_allocations": dummy_allocs,
            "initial_total": init_cost,
            "final_total": final_cost,
            "improvement": improvement,
            "improvement_percent": pct,
            "method": algo_name,
            "optimized": optimized_applied,
            "is_optimal": bool(getattr(optimized, "is_optimal", False)) if optimized_applied else False,
            "reasons": reasons,
            "practical_meaning": meaning,
            "limitations": limitations,
            "supply_total": supply_total,
            "demand_total": demand_total,
            "balanced": abs(supply_total - demand_total) < 1e-9 and not balancing.get("dummy_source_added") and not balancing.get("dummy_destination_added"),
            "verification_passed": bool(verification.get("passed", False)),
            "value_label": vt_label,
        }

    def _assignment_business_report(self, data: Dict[str, Any]) -> Dict[str, Any]:
        result = data.get("result")
        problem = data.get("balanced_problem") or data.get("problem")
        verification = data.get("verification", {}) or {}
        if not result:
            return {"headline": "Assignment result", "executive_summary": "No result available.", "recommended_plan": [], "reasons": [], "practical_meaning": [], "limitations": []}

        row_names = list(getattr(problem, "row_names", None) or (problem.get("row_names", []) if isinstance(problem, dict) else []))
        col_names = list(getattr(problem, "col_names", None) or (problem.get("col_names", []) if isinstance(problem, dict) else []))
        def rname(i): return row_names[i] if i < len(row_names) else f"Worker {i+1}"
        def cname(j): return col_names[j] if j < len(col_names) else f"Job {j+1}"
        def is_dummy(name): return "dummy" in str(name).lower()

        assignments = []
        for a in (getattr(result, "assignments", None) or []):
            row = a.get("row") if isinstance(a, dict) else getattr(a, "row", None)
            col = a.get("col") if isinstance(a, dict) else getattr(a, "col", None)
            if row is None or col is None:
                continue
            rn, cn = rname(int(row)), cname(int(col))
            cost = a.get("original_cost", a.get("cost")) if isinstance(a, dict) else getattr(a, "original_cost", getattr(a, "cost", None))
            entry = {"worker": rn, "task": cn, "cost": float(cost) if cost is not None else None,
                     "is_dummy": is_dummy(rn) or is_dummy(cn)}
            assignments.append(entry)

        real = [a for a in assignments if not a["is_dummy"]]
        dummy = [a for a in assignments if a["is_dummy"]]

        objective = data.get("objective_selection") or {}
        vt = (objective.get("value_type") or "").strip().lower()
        if vt == "other":
            vt_label = (objective.get("other_description") or "value").strip() or "value"
        elif vt and vt != "none":
            vt_label = vt
        else:
            # default from problem type
            ptype = ""
            prob = data.get("problem")
            if prob is not None:
                ptype = str(getattr(prob, "problem_type", prob.get("problem_type", "") if isinstance(prob, dict) else "")).lower()
            vt_label = "cost" if "min" in ptype else "value"
        direction = objective.get("resolved_direction") or objective.get("intent") or ("maximise" if "profit" in vt_label else "minimise")
        dir_word = "lowest" if direction == "minimise" else "highest"

        total = float(getattr(result, "total_cost", 0) or 0)
        pair_bits = [f"{a['worker']} assigned to {a['task']}" + (f" ({a['cost']:g})" if a['cost'] is not None else "") for a in real]
        summary = (
            f"Recommended assignment: {', '.join(pair_bits) if pair_bits else 'no real assignments'}. "
            f"This gives a total {vt_label} of {total:g}, based on the figures you provided."
        )
        if not getattr(result, "is_optimal", True):
            summary += " The lowest total was not confirmed by the improvement check."

        reasons = [
            "Each person/resource is matched to exactly one task, and each task is given to exactly one person/resource (a one-to-one assignment).",
        ]
        if getattr(result, "is_optimal", True):
            reasons.append(
                "The available pairings were compared, and no {dir_word} total {vt_label} was found for the figures provided.".format(dir_word=dir_word, vt_label=vt_label)
            )
        else:
            reasons.append("The lowest-total check was not completed, so this arrangement is not confirmed as the best available.")
        if dummy:
            reasons.append("A dummy row/column was added only to balance the table; dummy assignments are not real work assignments.")

        meaning = []
        for a in real:
            if a["cost"] is not None:
                meaning.append(f"Assign {a['worker']} to {a['task']} ({vt_label} {a['cost']:g}).")
            else:
                meaning.append(f"Assign {a['worker']} to {a['task']}.")
        if dummy:
            meaning.append("Dummy assignments (no real task/resource): " + ", ".join(f"{a['worker']} assigned to {a['task']}" for a in dummy) + ".")

        limitations = [
            f"This recommendation is based only on the {vt_label} values you entered.",
            "It assumes each resource can take exactly one task and each task needs exactly one resource, as entered.",
            "It does not consider skills, preferences, deadlines, or risk unless those are reflected in the numbers provided.",
        ]
        if not verification.get("passed", True):
            limitations.append("Verification reported an issue; review the result before acting on it.")

        key_findings = [
            f"Recommended total {vt_label}: {total:g}"
            + (f" ({dir_word} for this assignment)." if getattr(result, "is_optimal", True) else " (lowest total not confirmed)."),
            f"Number of real assignments: {len(real)}.",
            "All assignments are one-to-one (each resource to one task, each task to one resource)." if not dummy else "Dummy row/column was used only for balancing; real assignments remain one-to-one.",
        ]
        return {
            "headline": f"Best {vt_label} assignment plan",
            "executive_summary": summary,
            "key_findings": key_findings,
            "recommended_plan": real,
            "dummy_assignments": dummy,
            "final_total": total,
            "method": "Hungarian Method",
            "is_optimal": bool(getattr(result, "is_optimal", True)),
            "reasons": reasons,
            "practical_meaning": meaning,
            "limitations": limitations,
            "verification_passed": bool(verification.get("passed", False)),
            "value_label": vt_label,
        }
    def _assignment_key_decisions(self, data: Dict[str, Any]) -> List[str]:
        decisions: List[str] = []
        events_raw = data.get("events", [])
        for evt in events_raw:
            op = evt.get("operation", "")
            why = evt.get("why") or evt.get("why_optimal") or evt.get("why_selected")
            if why:
                decisions.append(f"[{op}] {why[:200]}")
            elif op in ("row_reduction", "column_reduction", "cover_zeros",
                        "matrix_adjustment", "complete"):
                decisions.append(
                    f"[{op}] {self._evt_text(evt, 'concise')}"
                )
        return decisions[:10]  # cap at 10 for readability

    def _assignment_optimality_reason(self, data: Dict[str, Any]) -> str:
        result = data.get("result")
        if result and hasattr(result, "is_optimal") and result.is_optimal:
            return (
                "The Hungarian Method guarantees an optimal assignment. "
                "After row and column reductions and iterative matrix adjustments, "
                "the minimum line cover equalled the matrix size, confirming that a "
                "complete independent zero assignment (and hence optimal solution) exists."
            )
        return "The Hungarian Method was applied; optimality status could not be confirmed."

    # ── Step-level query API ─────────────────────────────────────────────────

    def get_step_explanation(
        self,
        events: List[Dict[str, Any]],
        step_index: int,
        level: ExplanationLevel = ExplanationLevel.DETAILED,
    ) -> str:
        """Return the explanation for a specific event index at the requested level."""
        if step_index < 0 or step_index >= len(events):
            return "Invalid step index."
        evt = events[step_index]
        lvl = level.value if hasattr(level, "value") else str(level)
        if lvl == "concise":
            return self._evt_text(evt, "concise")
        if lvl == "technical":
            return self._evt_text(evt, "technical")
        return self._evt_text(evt, "detailed")

    def answer_why(
        self,
        events: List[Dict[str, Any]],
        step_index: int,
        question: str,
    ) -> str:
        """
        Answer a 'why' question about a specific step.

        question can be one of:
          "selected", "rejected", "stopped", "continued", "optimal",
          "dummy", "epsilon", "alternative", "loop", "what_if"
        """
        if step_index < 0 or step_index >= len(events):
            return "Invalid step index."
        evt = events[step_index]
        q = question.lower()

        if q == "selected":
            return evt.get("why_selected") or evt.get("explanation", "No selection detail available.")
        if q == "rejected":
            rej = evt.get("why_rejected", [])
            if isinstance(rej, list):
                return "; ".join(
                    str(r.get("reason", "")) for r in rej
                ) or "No rejection detail available."
            return str(rej)
        if q in ("stopped", "optimal"):
            return evt.get("why_stopped") or evt.get("why_optimal") or evt.get("explanation", "")
        if q == "continued":
            return (
                evt.get("why_continued")
                or f"The algorithm continued because: {evt.get('explanation', '')}"
            )
        if q == "dummy":
            return evt.get("what_if") or evt.get("detailed") or evt.get("explanation", "")
        if q == "epsilon":
            return evt.get("why") or evt.get("explanation", "")
        if q == "alternative":
            return (
                f"Alternative optima exist when non-basic cells have a zero improvement "
                f"index (transportation) or when additional zero cells exist in the final "
                f"reduced assignment matrix. "
                + evt.get("explanation", "")
            )
        if q == "loop":
            return (
                evt.get("loop_display")
                or str(evt.get("loop", "Loop not recorded for this step."))
            )
        if q == "what_if":
            wif = evt.get("what_if", {})
            if isinstance(wif, dict):
                desc = wif.get("description", "")
                alts = wif.get("alternatives", [])
                if alts:
                    alt_str = "; ".join(
                        f"Cell {a.get('cell')}: idx={a.get('improvement_index')}"
                        for a in alts
                    )
                    return f"{desc} Alternatives: {alt_str}"
                return desc or "No what-if detail available."
            return str(wif) or "No what-if detail available."

        return evt.get("explanation", "No detail available for this question.")
