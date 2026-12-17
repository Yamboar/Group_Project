"""Tests for the humanizer that turns solver coordinates into place/person names."""
from xai.humanize import NameMapper, humanize_structure, humanize_text

TP = NameMapper(
    "transportation",
    ["Sunyani", "Kumasi", "Accra"],
    ["Tema", "Takoradi", "Tamale", "Cape Coast"],
)
AP = NameMapper(
    "assignment",
    ["Ama", "Kofi", "Yaw"],
    ["Job A", "Job B", "Job C"],
)


# ── NameMapper lookups ──────────────────────────────────────────────────────

def test_indices_are_one_based():
    assert TP.row(1) == "Sunyani"
    assert TP.col(3) == "Tamale"
    assert TP.route(1, 3) == "Sunyani to Tamale"
    assert TP.row(0) is None
    assert TP.col(99) is None
    assert TP.route(99, 1) is None


def test_has_names():
    assert TP.has_names
    assert not NameMapper("transportation").has_names


# ── Transportation rewrites ─────────────────────────────────────────────────

def test_cell_coordinates_become_routes():
    text = "Cell (1,3): reduced cost = 0."
    assert humanize_text(text, TP) == "Sunyani to Tamale: reduced cost = 0."


def test_named_cell_becomes_route():
    text = "Cell (Source 2, Destination 1) is selected."
    assert humanize_text(text, TP) == "Kumasi to Tema is selected."


def test_loop_tokens_become_routes():
    text = "Loop: (+)1,1 -> (-)1,3."
    out = humanize_text(text, TP)
    assert "(+) Sunyani to Tema" in out
    assert "(-) Sunyani to Tamale" in out


def test_row_and_column_references_keep_their_context():
    text = "Maximum penalty at column (Destination 3), tie among row 1, row 2."
    out = humanize_text(text, TP)
    assert "column Tamale" in out
    assert "row Sunyani" in out
    assert "row Kumasi" in out


def test_source_and_destination_names():
    text = "Source 1 and Destination 2 are exhausted."
    assert humanize_text(text, TP) == "Sunyani and Takoradi are exhausted."


def test_symbolic_variables_are_named():
    assert humanize_text("x_{1,3} = 20", TP) == "x(Sunyani, Tamale) = 20"


def test_generic_word_cell_becomes_route():
    assert humanize_text("the cheapest cell", TP) == "the cheapest route"
    assert humanize_text("All cells are covered.", TP) == "All routes are covered."


def test_nested_pair_list_in_coordinate_context():
    text = "Alternative optima at [[2, 3]]."
    assert humanize_text(text, TP) == "Alternative optima at [Kumasi to Tamale]."


# ── Assignment rewrites ─────────────────────────────────────────────────────

def test_assignment_cell_and_names():
    assert humanize_text("Cell (2,1)", AP) == "Kofi to Job A"
    assert humanize_text("Worker 1 to Job 2", AP) == "Ama to Job B"


def test_assignment_keeps_the_word_cell():
    # Only transportation renames "cell" to "route".
    assert humanize_text("a covered cell", AP) == "a covered cell"


# ── Safety: maths and out-of-range values are untouched ─────────────────────

def test_min_max_calls_are_not_treated_as_routes():
    text = "Allocate min(20,25)=20 and max(1,3)=3."
    assert humanize_text(text, TP) == text


def test_out_of_range_coordinates_are_left_alone():
    text = "Cell (20,25) is outside the table."
    out = humanize_text(text, TP)
    assert "(20,25)" in out
    assert "Sunyani" not in out and "Kumasi" not in out


def test_numeric_vectors_are_not_treated_as_pairs():
    text = "Row penalties = [1, 2], Column penalties = [3, 1]."
    assert humanize_text(text, TP) == text


def test_dummy_labels_are_preserved():
    text = "Dummy Source 1 receives nothing."
    assert humanize_text(text, TP) == text


def test_text_without_names_is_unchanged():
    empty = NameMapper("transportation")
    text = "Cell (1,1) is chosen."
    assert humanize_text(text, empty) == text


# ── Structure walking ───────────────────────────────────────────────────────

def test_structure_walking_leaves_numbers_alone():
    payload = {
        "explanation": "Cell (1,2) is best.",
        "allocation": [[0, 20], [15, 0]],
        "nested": ["row 2"],
    }
    out = humanize_structure(payload, TP)
    assert out["explanation"] == "Sunyani to Takoradi is best."
    assert out["allocation"] == [[0, 20], [15, 0]]
    assert out["nested"] == ["row Kumasi"]
