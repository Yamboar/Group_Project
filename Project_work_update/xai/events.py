from dataclasses import dataclass, field
from typing import List, Dict, Any, Optional
from enum import Enum


class ExplanationLevel(Enum):
    CONCISE = "concise"
    DETAILED = "detailed"
    TECHNICAL = "technical"


class ExplanationCategory(Enum):
    VALIDATION = "validation"
    BALANCING = "balancing"
    ALLOCATION = "allocation"
    OPTIMIZATION = "optimization"
    VERIFICATION = "verification"
    COMPLETE = "complete"


@dataclass
class SolutionEvent:
    """A structured event produced by the algorithm engine."""
    event_id: int
    algorithm: str
    iteration: int
    operation: str
    category: ExplanationCategory
    cell: Optional[List[int]] = None
    quantity: Optional[float] = None
    cost_per_unit: Optional[float] = None
    total_cell_cost: Optional[float] = None
    improvement_index: Optional[float] = None
    adjustment_quantity: Optional[float] = None
    old_cost: Optional[float] = None
    new_cost: Optional[float] = None
    explanation_text: str = ""
    metadata: Dict[str, Any] = field(default_factory=dict)


@dataclass
class Explanation:
    """A human-readable explanation for a solution event."""
    event_id: int
    level: ExplanationLevel
    concise: str = ""
    detailed: str = ""
    technical: str = ""


@dataclass
class SolutionExplanation:
    """Complete explanation for a solved problem."""
    algorithm: str
    problem_type: str
    events: List[SolutionEvent]
    explanations: List[Explanation]
    summary: str = ""
    key_decisions: List[str] = field(default_factory=list)
    optimality_reason: str = ""
    # Which explanation engine produced this result: "rule_based" or "llm".
    engine: str = "rule_based"
    # Why the LLM fell back (rate limit, bad response, ...), when applicable.
    engine_note: str = ""
    # Optional grounding audit for LLM output (numeric factuality check).
    grounding: Optional[Dict[str, Any]] = None
    # Deterministic, business-oriented report built from the actual solver trace.
    business_report: Optional[Dict[str, Any]] = None
