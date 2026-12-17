"""LLM-backed explanation endpoints (hybrid mode).

These endpoints run the same deterministic OR engine as the rule-based
endpoints, then hand the verified trace to the LLM explainer. The rule-based
endpoints remain unchanged and always available.
"""
from typing import Any, Dict, List, Optional

from fastapi import APIRouter, HTTPException
from pydantic import BaseModel, Field

from backend.schemas import (
    AssignmentSolveRequest,
    ExplanationResponse,
    TransportationSolveRequest,
)
from backend.serializers import serialize_solution_explanation
from engine.assignment.solver import AssignmentSolver
from engine.transportation.solver import TransportationSolver
from xai.humanize import mapper_from_result, humanize_structure, humanize_text
from xai.llm_explanation_engine import LLMExplanationEngine

# Reuse the existing method maps / parsing so behaviour stays identical.
from backend.routers.transportation import METHOD_MAP
from backend.routers.assignment import _resolve_objective

router = APIRouter(prefix="/api/llm", tags=["llm"])

tp_solver = TransportationSolver()
ap_solver = AssignmentSolver()
llm_engine = LLMExplanationEngine()


class ChatMessage(BaseModel):
    role: str = Field(..., description="'user' or 'assistant'")
    content: str = Field(..., description="Message text")


class LLMChatRequest(BaseModel):
    problem_type: str = Field(
        "Transportation",
        description="'Transportation' or 'Assignment'",
    )
    solution: Dict[str, Any] = Field(
        ...,
        description="The serialized solver result to ground the conversation on.",
    )
    messages: List[ChatMessage] = Field(
        ...,
        description="Conversation so far (user/assistant turns).",
    )


@router.get("/status")
def llm_status() -> dict:
    """Report whether the LLM explainer is configured."""
    return llm_engine.status()


@router.post("/transportation/explain", response_model=ExplanationResponse)
def explain_transportation_llm(request: TransportationSolveRequest) -> dict:
    """Solve a transportation problem, then explain it with the LLM."""
    if request.method not in METHOD_MAP:
        raise HTTPException(
            status_code=400,
            detail=(
                f"Unknown method '{request.method}'. Must be one of: "
                f"'North-West Corner Method', 'Least Cost Method', "
                f"\"Vogel's Approximation Method\"."
            ),
        )

    result = tp_solver.solve(
        cost_matrix=request.cost_matrix,
        supply=request.supply,
        demand=request.demand,
        method=METHOD_MAP[request.method],
        source_names=request.source_names,
        dest_names=request.dest_names,
        optimize=request.optimize,
        restricted_cells=request.restricted_cells,
        prohibited_routes=request.restricted_routes,
    )
    if not result.get("success"):
        raise HTTPException(
            status_code=422,
            detail={
                "errors": result.get("errors", []),
                "message": "Transportation problem validation failed.",
            },
        )

    explanation = llm_engine.generate_transportation_explanation(result)
    payload = serialize_solution_explanation(explanation)
    return humanize_structure(payload, mapper_from_result(result))


@router.post("/assignment/explain", response_model=ExplanationResponse)
def explain_assignment_llm(request: AssignmentSolveRequest) -> dict:
    """Solve an assignment problem, then explain it with the LLM."""
    problem_type, _direction, _meta, _warning = _resolve_objective(request)

    result = ap_solver.solve(
        cost_matrix=request.cost_matrix,
        row_names=request.row_names,
        col_names=request.col_names,
        problem_type=problem_type,
        restricted_cells=request.restricted_cells,
        prohibited_assignments=request.prohibited_assignments,
    )
    if not result.get("success"):
        raise HTTPException(
            status_code=422,
            detail={
                "errors": result.get("errors", []),
                "message": "Assignment problem validation failed.",
            },
        )

    explanation = llm_engine.generate_assignment_explanation(result)
    payload = serialize_solution_explanation(explanation)
    return humanize_structure(payload, mapper_from_result(result))


@router.post("/chat")
def chat(request: LLMChatRequest) -> dict:
    """Interactive Q&A grounded on a solved problem's verified trace."""
    ptype = request.problem_type.strip().lower()
    if ptype not in ("transportation", "assignment"):
        raise HTTPException(
            status_code=400,
            detail="problem_type must be 'Transportation' or 'Assignment'.",
        )
    messages = [m.model_dump() for m in request.messages]
    response = llm_engine.chat(
        solution_data=request.solution,
        messages=messages,
        problem_type=request.problem_type,
    )
    if isinstance(response.get("reply"), str):
        response["reply"] = humanize_text(
            response["reply"], mapper_from_result(request.solution)
        )
    return response
