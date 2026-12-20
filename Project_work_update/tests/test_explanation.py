import re

from xai.explanation_engine import ExplanationEngine
from engine.transportation.solver import TransportationSolver
from engine.transportation.models import TransportationMethod
from engine.assignment.solver import AssignmentSolver
from engine.assignment.models import AssignmentProblemType


def test_explanation_generation_transportation():
    solver = TransportationSolver()
    result = solver.solve(
        cost_matrix=[[3, 1, 7], [4, 2, 4], [3, 3, 8]],
        supply=[3, 3, 4],
        demand=[4, 3, 3],
        method=TransportationMethod.NORTH_WEST,
    )
    engine = ExplanationEngine()
    explanation = engine.generate_transportation_explanation(result)

    assert explanation.algorithm == "North-West Corner Method"
    assert explanation.problem_type == "Transportation"
    assert explanation.summary
    assert len(explanation.key_decisions) > 0
    assert explanation.optimality_reason


def test_explanation_events_from_calculation():
    """Explanations must be traceable to actual events."""
    solver = TransportationSolver()
    result = solver.solve(
        cost_matrix=[[3, 1], [2, 6]],
        supply=[5, 6],
        demand=[5, 6],
        method=TransportationMethod.LEAST_COST,
    )
    engine = ExplanationEngine()
    explanation = engine.generate_transportation_explanation(result)
    # Each explanation corresponds to a real event
    assert len(explanation.events) == len(explanation.explanations)
    for e in explanation.explanations:
        assert e.event_id >= 1


def test_explanation_assignment():
    solver = AssignmentSolver()
    result = solver.solve(cost_matrix=[[2, 3], [3, 2]])
    engine = ExplanationEngine()
    explanation = engine.generate_assignment_explanation(result)
    assert explanation.algorithm == "Hungarian Method"
    assert explanation.problem_type == "Assignment"
    assert explanation.summary
    assert explanation.optimality_reason


def test_concise_vs_detailed():
    """Concise and detailed explanations should differ."""
    solver = TransportationSolver()
    result = solver.solve(
        cost_matrix=[[3, 1], [2, 6]],
        supply=[5, 6],
        demand=[5, 6],
        method=TransportationMethod.NORTH_WEST,
    )
    engine = ExplanationEngine()
    explanation = engine.generate_transportation_explanation(result)
    # At least some concise/detailed differ
    has_difference = any(e.concise != e.detailed for e in explanation.explanations)
    assert has_difference


def test_balancing_explanation_included():
    solver = TransportationSolver()
    result = solver.solve(
        cost_matrix=[[3, 1], [2, 6]],
        supply=[10, 5],
        demand=[5, 6],
        method=TransportationMethod.NORTH_WEST,
    )
    engine = ExplanationEngine()
    explanation = engine.generate_transportation_explanation(result)
    # Balancing event should be recorded
    bal_exps = [e for e in explanation.explanations
                if "dummy" in (e.detailed or "").lower() or "balance" in (e.detailed or "").lower()]
    assert len(bal_exps) > 0


INTERNAL_TERMS = re.compile(
    r"north-west|least cost|vogel|stepping stone|hungarian|objective function|"
    r"reduced cost|opportunity cost|independent zeros|row reduction|column reduction",
    re.I,
)


def _report_text(report):
    parts = []
    for key in ("executive_summary", "headline"):
        parts.append(str(report.get(key, "")))
    for key in ("key_findings", "reasons", "practical_meaning", "limitations"):
        parts.extend(str(item) for item in (report.get(key) or []))
    return " ".join(parts)


def test_business_report_avoids_algorithm_terminology():
    """Management report text must not expose solver procedure names."""
    tp = TransportationSolver().solve(
        cost_matrix=[[8, 6, 10], [9, 12, 13]],
        supply=[20, 30],
        demand=[10, 25, 15],
        source_names=["Warehouse A", "Warehouse B"],
        dest_names=["Market X", "Market Y", "Market Z"],
        method=TransportationMethod.VOGEL,
    )
    tp_report = ExplanationEngine().generate_transportation_explanation(tp).business_report
    assert not INTERNAL_TERMS.search(_report_text(tp_report))

    tp_no_opt = TransportationSolver().solve(
        cost_matrix=[[8, 6], [9, 12]],
        supply=[20, 30],
        demand=[25, 25],
        method=TransportationMethod.LEAST_COST,
        optimize=False,
    )
    no_opt_report = ExplanationEngine().generate_transportation_explanation(tp_no_opt).business_report
    assert not INTERNAL_TERMS.search(_report_text(no_opt_report))

    ap = AssignmentSolver().solve(cost_matrix=[[4, 1, 3], [2, 0, 5], [3, 2, 2]])
    ap_report = ExplanationEngine().generate_assignment_explanation(ap).business_report
    assert not INTERNAL_TERMS.search(_report_text(ap_report))


def test_business_report_totals_match_original_costs():
    """Recommended plans must reconcile with the solver's reported total."""
    tp = TransportationSolver().solve(
        cost_matrix=[[8, 6, 10], [9, 12, 13]],
        supply=[20, 30],
        demand=[10, 25, 15],
        method=TransportationMethod.VOGEL,
    )
    tp_report = ExplanationEngine().generate_transportation_explanation(tp).business_report
    assert abs(sum(row["line_cost"] for row in tp_report["recommended_plan"])
               - tp_report["final_total"]) < 1e-6

    ap = AssignmentSolver().solve(cost_matrix=[[4, 1, 3], [2, 0, 5], [3, 2, 2]])
    ap_report = ExplanationEngine().generate_assignment_explanation(ap).business_report
    assert abs(sum(row["cost"] for row in ap_report["recommended_plan"])
               - ap_report["final_total"]) < 1e-6

