"""Turn solver coordinates into human-readable names.

The optimisation engines describe decisions with 1-based coordinates such as
``Cell (1,3)`` or ``row 2``. Those are precise but hard to read. This module
rewrites such references into the user's own labels, e.g. ``Sunyani to Tamale``
(transportation) or ``Ama to Job B`` (assignment).

Only *string values* are rewritten; numeric matrices and other data are left
untouched. Unknown or out-of-range coordinates are kept verbatim so that
mathematical snippets such as ``min(20,25)`` are never mistaken for a route.
"""
from __future__ import annotations

import re
from typing import Any, Dict, Iterable, List, Optional, Sequence


def _as_list(value: Any) -> List[Any]:
    if value is None:
        return []
    if isinstance(value, (list, tuple)):
        return list(value)
    return []


def _names(container: Any, key: str) -> List[str]:
    """Read a names list from a dataclass-like object or a dict."""
    if container is None:
        return []
    if isinstance(container, dict):
        return [str(v) for v in _as_list(container.get(key))]
    return [str(v) for v in _as_list(getattr(container, key, None))]


class NameMapper:
    """Maps 1-based solver coordinates to human-readable labels."""

    def __init__(
        self,
        mode: str = "transportation",
        row_names: Optional[Sequence[str]] = None,
        col_names: Optional[Sequence[str]] = None,
    ) -> None:
        self.mode = mode
        self.row_names = list(row_names or [])
        self.col_names = list(col_names or [])

    # -- individual lookups ------------------------------------------------
    def row(self, index_1based: int) -> Optional[str]:
        i = index_1based - 1
        if 0 <= i < len(self.row_names):
            return self.row_names[i]
        return None

    def col(self, index_1based: int) -> Optional[str]:
        j = index_1based - 1
        if 0 <= j < len(self.col_names):
            return self.col_names[j]
        return None

    def route(self, row_1based: int, col_1based: int) -> Optional[str]:
        r = self.row(row_1based)
        c = self.col(col_1based)
        if r is None or c is None:
            return None
        return f"{r} to {c}"

    @property
    def has_names(self) -> bool:
        return bool(self.row_names or self.col_names)


def mapper_from_result(result: Any) -> NameMapper:
    """Build a mapper from a solver result (raw dataclasses or serialized dict)."""
    if not isinstance(result, dict):
        result = {}
    balanced = result.get("balanced_problem")
    problem = result.get("problem")

    src = _names(balanced, "source_names") or _names(problem, "source_names")
    dst = _names(balanced, "dest_names") or _names(problem, "dest_names")
    if src or dst:
        return NameMapper("transportation", src, dst)

    rows = _names(balanced, "row_names") or _names(problem, "row_names")
    cols = _names(balanced, "col_names") or _names(problem, "col_names")
    return NameMapper("assignment", rows, cols)


# ---------------------------------------------------------------------------
# Regular expressions (ordered from most specific to most general)
# ---------------------------------------------------------------------------
_LOOP_TOKEN = re.compile(r"\(([+\-−])\)\s*(\d+)\s*,\s*(\d+)")
_CELL_ENTITY = re.compile(
    r"\b[Cc]ell\s*\(\s*(\d+)\s*,\s*(\d+)\s*\)\s*"
    r"\(\s*(?:Destination\s+(\d+)\s*,\s*Source\s+(\d+)|"
    r"Source\s+(\d+)\s*,\s*Destination\s+(\d+))\s*\)",
    re.IGNORECASE,
)
_CELL_NAMED = re.compile(
    r"\b[Cc]ell\s*\(\s*Source\s+(\d+)\s*,\s*Destination\s+(\d+)\s*\)",
    re.IGNORECASE,
)
_CELL_COORD = re.compile(r"\b[Cc]ell\s*\(\s*(\d+)\s*,\s*(\d+)\s*\)")
_CELL_BRACKET = re.compile(r"\b[Cc]ell\s*\[\s*(\d+)\s*,\s*(\d+)\s*\]")
_NAMED_DEST_SOURCE = re.compile(
    r"\(\s*Destination\s+(\d+)\s*,\s*Source\s+(\d+)\s*\)", re.IGNORECASE
)
_NAMED_SOURCE_DEST = re.compile(
    r"\(\s*Source\s+(\d+)\s*,\s*Destination\s+(\d+)\s*\)", re.IGNORECASE
)
_X_SUB = re.compile(r"x_?\{\s*(\d+)\s*,\s*(\d+)\s*\}")
_ROWCOL_ENTITY = re.compile(
    r"\b([Rr]ow|[Cc]olumn|[Cc]ol)\s*\(\s*(Source|Destination)\s+(\d+)\s*\)"
)
_SOURCE = re.compile(r"(?<!Dummy )(?<!dummy )\bSource\s+(\d+)\b")
_DEST = re.compile(r"(?<!Dummy )(?<!dummy )\bDestination\s+(\d+)\b")
_S_SHORT = re.compile(r"\bS(\d+)\b")
_D_SHORT = re.compile(r"\bD(\d+)\b")
_ROUTE_BRACKET = re.compile(r"\b(?:[Rr]oute|[Cc]ell)\s*\[\s*(\d+)\s*,\s*(\d+)\s*\]")
_ROWCOL = re.compile(
    r"(?<!Dummy )(?<!dummy )(?<!DUMMY )\b([Rr]ow|[Cc]olumn|[Cc]ol)\s+(\d+)\b"
)
_PAIR_PAREN = re.compile(r"(?<!min)(?<!max)(?<!min )(?<!max )\(\s*(\d+)\s*,\s*(\d+)\s*\)")
_PAIR_BRACKET = re.compile(r"\[\s*(\d+)\s*,\s*(\d+)\s*\]")
# A nested list of pairs, e.g. "cells [[1, 3], [2, 4]]". Restricting this to a
# coordinate context keeps plain numeric vectors such as a 2-destination
# penalty list "[1, 2]" from being mistaken for a route.
_NESTED_PAIR_LIST = re.compile(
    r"\b(cells?|routes?|optima|positions?|matching|at)\b(\s*[:=]?\s*)"
    r"(\[\s*(?:\[\s*\d+\s*,\s*\d+\s*\]\s*,?\s*)+\])",
    re.IGNORECASE,
)
_WORKER = re.compile(r"\b[Ww]orker\s+(\d+)\b")
_JOB = re.compile(r"\b[Jj]ob\s+(\d+)\b")
_CELL_WORD_PLURAL = re.compile(r"\bcells\b")
_CELL_WORD_PLURAL_CAP = re.compile(r"\bCells\b")
_CELL_WORD_PAREN = re.compile(r"\bcell\(s\)")
_CELL_WORD = re.compile(r"\bcell\b")
_CELL_WORD_CAP = re.compile(r"\bCell\b")


def _replace_route(match: re.Match, mapper: NameMapper) -> str:
    route = mapper.route(int(match.group(1)), int(match.group(2)))
    return route if route else match.group(0)


def humanize_text(text: str, mapper: NameMapper) -> str:
    """Rewrite coordinate references in a single string."""
    if not isinstance(text, str) or not text or not mapper.has_names:
        return text

    # 1. Stepping-Stone loop tokens: "(+)1,1" -> "(+) Sunyani to Tema"
    def _loop(match: re.Match) -> str:
        route = mapper.route(int(match.group(2)), int(match.group(3)))
        if not route:
            return match.group(0)
        return f"({match.group(1)}) {route}"

    text = _LOOP_TOKEN.sub(_loop, text)

    # 2. Cell references, including an optional redundant "(Destination j, Source i)".
    def _cell_entity(match: re.Match) -> str:
        route = mapper.route(int(match.group(1)), int(match.group(2)))
        return route if route else match.group(0)

    text = _CELL_ENTITY.sub(_cell_entity, text)

    def _cell_named(match: re.Match) -> str:
        route = mapper.route(int(match.group(1)), int(match.group(2)))
        return route if route else match.group(0)

    text = _CELL_NAMED.sub(_cell_named, text)
    text = _CELL_COORD.sub(lambda m: _replace_route(m, mapper), text)
    text = _CELL_BRACKET.sub(lambda m: _replace_route(m, mapper), text)

    # 3. Bare "(Destination j, Source i)" pairs written by the LLM.
    def _dest_source(match: re.Match) -> str:
        route = mapper.route(int(match.group(2)), int(match.group(1)))
        return route if route else match.group(0)

    def _source_dest(match: re.Match) -> str:
        route = mapper.route(int(match.group(1)), int(match.group(2)))
        return route if route else match.group(0)

    text = _NAMED_DEST_SOURCE.sub(_dest_source, text)
    text = _NAMED_SOURCE_DEST.sub(_source_dest, text)

    # 4. Symbolic variables: x_{1,3} -> x(Sunyani, Tamale)
    def _x_sub(match: re.Match) -> str:
        r = mapper.row(int(match.group(1)))
        c = mapper.col(int(match.group(2)))
        if r is None or c is None:
            return match.group(0)
        return f"x({r}, {c})"

    text = _X_SUB.sub(_x_sub, text)

    # 5. "column (Destination 3)" -> "column Tamale"
    def _rowcol_entity(match: re.Match) -> str:
        label = match.group(1).lower()
        kind = match.group(2).lower()
        index = int(match.group(3))
        name = mapper.row(index) if kind == "source" else mapper.col(index)
        if name is None:
            return match.group(0)
        word = "row" if label.startswith("row") or kind == "source" else "column"
        return f"{word} {name}"

    text = _ROWCOL_ENTITY.sub(_rowcol_entity, text)

    # 6. "Source 1" / "Destination 2" -> labels.
    def _source(match: re.Match) -> str:
        return mapper.row(int(match.group(1))) or match.group(0)

    def _dest(match: re.Match) -> str:
        return mapper.col(int(match.group(1))) or match.group(0)

    text = _SOURCE.sub(_source, text)
    text = _DEST.sub(_dest, text)
    # S1 / D2 shorthand (only when we have names to map to)
    text = _S_SHORT.sub(lambda m: mapper.row(int(m.group(1))) or m.group(0), text)
    text = _D_SHORT.sub(lambda m: mapper.col(int(m.group(1))) or m.group(0), text)

    # 7. "row 2 column 3" / "row 2 to column 3" / "row 2, column 3" -> route
    def _rowcol_pair(m):
        r = mapper.row(int(m.group(1)))
        c = mapper.col(int(m.group(2)))
        if r is None or c is None:
            return m.group(0)
        return f"{r} to {c}"
    text = re.sub(r"(?<!Dummy )(?<!dummy )\b[Rr]ow\s+(\d+)\s*(?:,\s*|\s+to\s+|\s+)\s*[Cc]olumn\s+(\d+)\b", _rowcol_pair, text)
    text = re.sub(r"(?<!Dummy )(?<!dummy )\b[Rr]ow\s+(\d+)\s*(?:,\s*|\s+to\s+|\s+)\s*[Cc]ol\s+(\d+)\b", _rowcol_pair, text)

    # 7. "row 2" / "column 3" -> "row Kumasi" / "column Tamale".
    def _rowcol(match: re.Match) -> str:
        label = match.group(1).lower()
        index = int(match.group(2))
        name = mapper.row(index) if label.startswith("row") else mapper.col(index)
        if name is None:
            return match.group(0)
        word = "row" if label.startswith("row") else "column"
        return f"{word} {name}"

    text = _ROWCOL.sub(_rowcol, text)

    # Assignment engines and the LLM sometimes spell out "Worker 1" / "Job 2".
    if mapper.mode == "assignment":
        def _worker(match: re.Match) -> str:
            return mapper.row(int(match.group(1))) or match.group(0)

        def _job(match: re.Match) -> str:
            return mapper.col(int(match.group(1))) or match.group(0)

        text = _WORKER.sub(_worker, text)
        text = _JOB.sub(_job, text)

    # 7b. "route [1,2]" / "cell [1,2]" bracket notation
    text = _ROUTE_BRACKET.sub(lambda m: _replace_route(m, mapper), text)

    # 8. Pair lists: "[(1, 2), (3, 4)]" and "cells [[2, 3]]".
    text = _PAIR_PAREN.sub(lambda m: _replace_route(m, mapper), text)

    def _nested_pairs(match: re.Match) -> str:
        prefix, sep, block = match.group(1), match.group(2), match.group(3)
        block = _PAIR_BRACKET.sub(lambda m: _replace_route(m, mapper), block)
        return f"{prefix}{sep}{block}"

    text = _NESTED_PAIR_LIST.sub(_nested_pairs, text)

    # 9. In transportation problems a "cell" is really a route.
    if mapper.mode == "transportation":
        text = _CELL_WORD_PAREN.sub("route(s)", text)
        text = _CELL_WORD_PLURAL.sub("routes", text)
        text = _CELL_WORD_PLURAL_CAP.sub("Routes", text)
        text = _CELL_WORD.sub("route", text)
        text = _CELL_WORD_CAP.sub("Route", text)

    return text


def humanize_structure(obj: Any, mapper: NameMapper) -> Any:
    """Recursively rewrite every string inside a JSON-like structure."""
    if isinstance(obj, str):
        return humanize_text(obj, mapper)
    if isinstance(obj, list):
        return [humanize_structure(v, mapper) for v in obj]
    if isinstance(obj, tuple):
        return [humanize_structure(v, mapper) for v in obj]
    if isinstance(obj, dict):
        return {k: humanize_structure(v, mapper) for k, v in obj.items()}
    return obj
