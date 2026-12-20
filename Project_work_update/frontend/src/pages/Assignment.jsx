import { useState } from 'react'
import EditableMatrix from '../components/EditableMatrix.jsx'
import DataTable from '../components/DataTable.jsx'
import ObjectiveSelector from '../components/ObjectiveSelector.jsx'
import AITab from '../components/AITab.jsx'
import SolutionReport from '../components/SolutionReport.jsx'
import { solveAssignment, explainAssignment } from '../api/client.js'

const fmt = (v) =>
  Number(v).toLocaleString(undefined, {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  })

/* ───────── Main page ────────────────────────────── */
function Assignment() {
  const [tab, setTab] = useState('input')

  const [numRows,      setNumRows]      = useState(4)
  const [numCols,      setNumCols]      = useState(4)
  const [costMatrix,   setCostMatrix]   = useState(() =>
    Array.from({ length: 4 }, () => Array(4).fill(0)),
  )
  const [restrictedMask, setRestrictedMask] = useState(() =>
    Array.from({ length: 4 }, () => Array(4).fill(false)),
  )
  const [rowNamesInput, setRowNamesInput] = useState('')
  const [colNamesInput, setColNamesInput] = useState('')
  const [objective,    setObjective]    = useState(null)

  const problemType = objective?.intent === 'maximise' ? 'Maximization' : 'Minimization'

  const [result,      setResult]      = useState(null)
  const [explanation, setExplanation] = useState(null)
  const [lastPayload, setLastPayload] = useState(null)
  const [loading,     setLoading]     = useState(false)
  const [error,       setError]       = useState('')

  const defaultRowNames = Array.from({ length: numRows }, (_, i) => `Worker ${i+1}`)
  const defaultColNames = Array.from({ length: numCols }, (_, j) => `Job ${j+1}`)

  const parseNames = (str, defaults) => {
    const parsed = str.split(',').map((s) => s.trim()).filter(Boolean)
    return parsed.length === defaults.length ? parsed : defaults
  }

  const rowNames = parseNames(rowNamesInput, defaultRowNames)
  const colNames = parseNames(colNamesInput, defaultColNames)

  const changeNumRows = (val) => {
    const n = Math.min(20, Math.max(1, val))
    setNumRows(n)
    setCostMatrix((prev) => {
      const next = prev.slice(0, n)
      while (next.length < n) next.push(Array(numCols).fill(0))
      return next
    })
    setRestrictedMask((prev) => {
      const next = prev.slice(0, n)
      while (next.length < n) next.push(Array(numCols).fill(false))
      return next
    })
  }

  const changeNumCols = (val) => {
    const n = Math.min(20, Math.max(1, val))
    setNumCols(n)
    setCostMatrix((prev) =>
      prev.map((row) => {
        const next = row.slice(0, n)
        while (next.length < n) next.push(0)
        return next
      }),
    )
    setRestrictedMask((prev) =>
      prev.map((row) => {
        const next = row.slice(0, n)
        while (next.length < n) next.push(false)
        return next
      }),
    )
  }

  const toggleRestricted = (r, c) => {
    setRestrictedMask((prev) =>
      prev.map((row, i) =>
        i === r ? row.map((v, j) => (j === c ? !v : v)) : row,
      ),
    )
  }

  /* Cells that must be resolved before solving: blank or negative and not
     marked Restricted. Restricted cells may hold any placeholder value. */
  const invalidCells = []
  costMatrix.forEach((row, r) =>
    row.forEach((value, c) => {
      if (restrictedMask[r]?.[c]) return
      const s = String(value ?? '').trim()
      if (s === '' || (!Number.isNaN(Number(s)) && Number(s) < 0)) {
        invalidCells.push({ r, c })
      }
    }),
  )

  const markInvalidAsRestricted = () => {
    setRestrictedMask((prev) =>
      prev.map((row, r) =>
        row.map((v, c) => (invalidCells.some((ic) => ic.r === r && ic.c === c) ? true : v)),
      ),
    )
  }

  const handleSolve = async () => {
    setLoading(true)
    setError('')
    setResult(null)
    setExplanation(null)

    if (invalidCells.length > 0) {
      setError(
        `${invalidCells.length} cell(s) are blank or negative, which is not allowed. ` +
        `Mark them as Restricted (click 🚫) or enter a valid cost of 0 or more.`,
      )
      setLoading(false)
      return
    }

    const restrictedCells = []
    costMatrix.forEach((row, r) =>
      row.forEach((_, c) => {
        if (restrictedMask[r]?.[c]) restrictedCells.push([r, c])
      }),
    )

    const payload = {
      cost_matrix:  costMatrix.map((row, r) =>
        row.map((v, c) => {
          if (restrictedMask[r]?.[c]) return null
          const s = String(v ?? '').trim()
          if (s === '' || Number.isNaN(Number(s))) return null
          return Number(v)
        }),
      ),
      problem_type: problemType,
      row_names:    rowNames,
      col_names:    colNames,
      restricted_cells: restrictedCells,
      objective,
    }

    try {
      const data = await solveAssignment(payload)
      setResult(data)
      setLastPayload(payload)
      try {
        const expl = await explainAssignment(payload)
        setExplanation(expl)
      } catch { /* optional */ }
      setTab('solution')
    } catch (err) {
      const detail = err.response?.data?.detail
      const status = err.response?.status
      let msg
      if (Array.isArray(detail?.errors)) {
        msg = detail.errors.join('; ')
      } else if (typeof detail === 'string') {
        msg = detail
      } else if (detail?.message) {
        msg = detail.message
      } else if (status === 500) {
        msg = 'Server error (500) — check that the backend is running and restart it.'
      } else if (!err.response) {
        msg = 'Cannot reach the backend. Make sure the FastAPI server is running on port 8000.'
      } else {
        msg = `Failed to solve the assignment problem. (HTTP ${status ?? 'unknown'})`
      }
      setError(msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div>
      {/* Page header */}
      <div className="page-header">
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', marginBottom: '0.35rem' }}>
          <span style={{ fontSize: '1.75rem' }}>📋</span>
          <h1 className="page-title">
            <span className="page-title-gradient">Assignment</span> Problem Solver
          </h1>
        </div>
        <p className="page-subtitle">
          Hungarian Method · Minimization &amp; Maximization · Rectangular Matrix Support
        </p>
      </div>

      {/* Tabs */}
      <div className="tabs">
        {[
          { id: 'input',    label: '1 · Input',   icon: '📝' },
          { id: 'solution', label: '2 · Solution', icon: '✅' },
          { id: 'details',  label: '3 · Steps',    icon: '🔍' },
          { id: 'ai',       label: '4 ? Explanations', icon: '🤖' },
        ].map((t) => (
          <button
            key={t.id}
            className={`tab-btn ${tab === t.id ? 'active' : ''}`}
            onClick={() => setTab(t.id)}
          >
            {t.icon} {t.label}
          </button>
        ))}
      </div>

      {/* ─── INPUT ─────────────────────────────────── */}
      {tab === 'input' && (
        <div className="tab-content">
          {/* Dimensions + type */}
          <div className="card">
            <div className="card-title">📐 Problem Setup</div>
            <div className="grid-2">
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Workers / Resources</label>
                <input
                  type="number" className="form-control" min="1" max="20"
                  value={numRows}
                  onChange={(e) => changeNumRows(parseInt(e.target.value, 10) || 1)}
                />
              </div>
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Jobs / Tasks</label>
                <input
                  type="number" className="form-control" min="1" max="20"
                  value={numCols}
                  onChange={(e) => changeNumCols(parseInt(e.target.value, 10) || 1)}
                />
              </div>
            </div>
          </div>

          {/* Objective selection */}
          <ObjectiveSelector mode="free" onChange={setObjective} />

          {/* Cost matrix */}
          <div className="card">
            <div className="card-title">
              {problemType === 'Minimization' ? '💰 Cost Matrix' : '🏆 Profit Matrix'}
            </div>
            <EditableMatrix
              rows={numRows} cols={numCols}
              rowNames={rowNames} colNames={colNames}
              values={costMatrix} onChange={setCostMatrix}
              restricted={restrictedMask} onToggleRestricted={toggleRestricted}
              cornerLabel="Workers / Jobs" relationNoun="assignment"
            />
            {invalidCells.length > 0 && (
              <div className="alert alert-warning" style={{ marginTop: '0.75rem' }}>
                <span className="alert-icon">🚫</span>
                <span>
                  <strong>{invalidCells.length} cell{invalidCells.length === 1 ? '' : 's'} is blank or negative</strong> — costs must be 0 or more.{' '}
                  {invalidCells
                    .map(({ r, c }) => `${rowNames[r] ?? `Worker ${r + 1}`} → ${colNames[c] ?? `Job ${c + 1}`}`)
                    .join(', ')}
                  .
                </span>
                <button
                  className="btn btn-sm btn-secondary"
                  style={{ marginLeft: '0.75rem' }}
                  onClick={markInvalidAsRestricted}
                >
                  🚫 Mark as Restricted{invalidCells.length > 1 ? ` (${invalidCells.length})` : ''}
                </button>
              </div>
            )}
          </div>

          {/* Custom names */}
          <div className="card">
            <div className="card-title">🏷️ Custom Labels (optional)</div>
            <div className="grid-2">
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Row names (comma-separated)</label>
                <input
                  className="form-control"
                  value={rowNamesInput}
                  placeholder={defaultRowNames.join(', ')}
                  onChange={(e) => setRowNamesInput(e.target.value)}
                />
              </div>
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Column names (comma-separated)</label>
                <input
                  className="form-control"
                  value={colNamesInput}
                  placeholder={defaultColNames.join(', ')}
                  onChange={(e) => setColNamesInput(e.target.value)}
                />
              </div>
            </div>
          </div>

          {numRows !== numCols && (
            <div className="alert alert-warning">
              <span className="alert-icon">⚠️</span>
              Rectangular matrix ({numRows}×{numCols}): dummy{' '}
              {numRows < numCols ? 'rows' : 'columns'} will be added automatically.
            </div>
          )}

          {error && (
            <div className="alert alert-error">
              <span className="alert-icon">❌</span>{error}
            </div>
          )}

          <button
            className="btn btn-primary btn-block btn-lg"
            onClick={handleSolve}
            disabled={loading || invalidCells.length > 0}
            style={{ marginTop: '0.5rem' }}
          >
            {loading
              ? <><span className="spinner" /> Solving with Hungarian Method...</>
              : invalidCells.length > 0
                ? '🚫 Resolve invalid cells before solving'
                : '🧠  Solve Assignment Problem'}
          </button>
        </div>
      )}

      {/* ─── SOLUTION ──────────────────────────────── */}
      {tab === 'solution' && (
        <div className="tab-content">
          {loading ? (
            <div className="loading-box">
              <span className="spinner spinner-dark" /> Solving...
            </div>
          ) : !result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Input your problem and click Solve to see results.
            </div>
          ) : (
            <SolutionReport
              problemType="Assignment"
              result={result}
              explanation={explanation}
              onOpenSteps={() => setTab('details')}
            />
          )}
        </div>
      )}

      {/* ─── DETAILS ───────────────────────────────── */}
      {tab === 'details' && (
        <div className="tab-content">
          {loading ? (
            <div className="loading-box">
              <span className="spinner spinner-dark" /> Loading...
            </div>
          ) : !result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Solve a problem first to see Hungarian Method steps.
            </div>
          ) : (
            <DetailsView result={result} />
          )}
        </div>
      )}
      {/* ─── AI EXPLANATION ────────────────────────── */}
      {tab === 'ai' && (
        <div className="tab-content">
          {!result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Solve an assignment first to see the business explanation and recommendations.
            </div>
          ) : (
            <AITab
              problemType="Assignment"
              result={result}
              verifiedExplanation={explanation}
              onOpenSteps={() => setTab('details')}
            />
          )}
        </div>
      )}
    </div>
  )
}

function DetailsView({ result }) {
  const hungarian = result.result
  if (!hungarian) {
    return <div className="alert alert-info"><span className="alert-icon">i</span>No solution data.</div>
  }

  const prob = result.problem
  const origRows = prob?.row_names || []
  const origCols = prob?.col_names || []
  const balancedN = hungarian.final_matrix?.length || Math.max(origRows.length, origCols.length)
  const balRows = [...origRows]
  const balCols = [...origCols]
  while (balRows.length < balancedN) balRows.push(`Dummy Row ${balRows.length - origRows.length + 1}`)
  while (balCols.length < balancedN) balCols.push(`Dummy Col ${balCols.length - origCols.length + 1}`)
  const matrixCols = ['', ...balCols]
  const restrictedCells = prob?.restricted_cells || []

  const fmtMatrix = (v) =>
    v === null || v === undefined || Number.isNaN(Number(v)) ? null : Number(v)
  const matrixRow = (row, r) => [balRows[r] ?? `R${r+1}`, ...row.map(fmtMatrix)]

  const STEP_COLORS = {
    row_reduction:    'var(--brand-purple)',
    column_reduction: 'var(--brand-blue)',
    cover_zeros:      'var(--brand-teal)',
    matrix_adjustment:'var(--brand-orange)',
    final_assignment: 'var(--brand-green)',
    initial_matrix:   'var(--gray-500)',
  }

  const probType = prob?.problem_type || 'Assignment'
  const isMin = /min/i.test(String(probType))
  const total = hungarian.total_cost ?? hungarian.original_total_cost
  const assignments = (hungarian.assignments || []).filter(a => {
    const rn = (a.row_name ?? balRows[a.row] ?? '').toLowerCase()
    const cn = (a.col_name ?? balCols[a.col] ?? '').toLowerCase()
    return !rn.includes('dummy') && !cn.includes('dummy')
  })

  const [showAll, setShowAll] = useState(false)
  const [stepIdx, setStepIdx] = useState(0)
  const steps = hungarian.steps || []

  const opNarration = (op) => {
    switch (op) {
      case 'initial_matrix': return "Let's start by writing the cost/value matrix clearly. This is our starting point."
      case 'row_reduction': return "Now we do row reduction. For each row, find the smallest value in that row and subtract it from every value in the same row. This creates at least one zero in each row."
      case 'column_reduction': return "Next we do column reduction. For each column, find the smallest value in that column and subtract it from every value in that column. This creates zeros in columns too."
      case 'cover_zeros': return "Now we test whether we can make a complete assignment. We cover all zeros using the minimum number of horizontal and vertical lines."
      case 'matrix_adjustment': return "We cannot make a complete assignment yet. So we adjust the matrix: subtract the smallest uncovered value from uncovered cells, and add it where lines cross. This creates new zeros."
      case 'final_assignment': return "Now we can select independent zeros (one per row and one per column). This gives the final one-to-one assignment."
      default: return "Let's examine this step carefully."
    }
  }

  return (
    <div>
      <div className="section-divider">Examination-style question</div>
      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Question</div>
        <p style={{ marginTop: 0, lineHeight: 1.8 }}>
          The table below shows the {isMin ? 'cost' : 'profit/value'} of assigning each worker/resource to each task.
          Using the <strong>Hungarian Method</strong>, determine the best one-to-one assignment that {isMin ? 'minimizes the total cost' : 'maximizes the total value'}.
        </p>
        <div className="table-wrap">
          <DataTable columns={matrixCols} rows={(prob?.cost_matrix || []).map((row, r) => [origRows[r] ?? `Worker ${r+1}`, ...row.map(v => v === null ? null : Number(v))])} />
        </div>
      </div>

      <div className="card card-blue" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Lecturer's introduction</div>
        <p style={{ margin: 0, lineHeight: 1.8 }}>
          Let's read the question carefully. Each row is a worker/resource and each column is a task. Each number is the {isMin ? 'cost' : 'value'} for that person doing that task.
          We need a one-to-one assignment: each worker gets one task and each task gets one worker.
          The Hungarian Method works by reducing the matrix (row/column reduction), creating zeros, and then selecting a complete set of independent zeros.
          {origRows.length !== origCols.length ? ' Because the table is not square, a dummy row/column is added for balancing; dummy assignments are not real work.' : ' The table is already square, so no dummy row/column is needed.'}
        </p>
      </div>

      {steps.length > 0 && (
        <>
          <div className="section-divider">Hungarian Method Steps</div>
          <div className="card" style={{ marginBottom: '0.75rem', padding: '0.85rem 1rem' }}>
            <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center', flexWrap: 'wrap' }}>
              <strong style={{ fontSize: '0.9rem' }}>Progress:</strong>
              <span style={{ color: 'var(--text-secondary)', fontSize: '0.88rem' }}>{steps.length} step(s)</span>
              <span style={{ flex: 1 }} />
              <button className="btn btn-secondary btn-sm" onClick={() => setShowAll(v => !v)}>{showAll ? 'Collapse all steps' : 'Expand all steps'}</button>
            </div>
            <div style={{ marginTop: '0.6rem', display: 'flex', gap: '0.5rem', alignItems: 'center', flexWrap: 'wrap' }}>
              <button className="btn btn-secondary btn-sm" disabled={stepIdx <= 0} onClick={() => setStepIdx(i => Math.max(0, i - 1))}>Previous</button>
              <span style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>Step {stepIdx + 1} of {steps.length}</span>
              <button className="btn btn-secondary btn-sm" disabled={stepIdx >= steps.length - 1} onClick={() => setStepIdx(i => Math.min(steps.length - 1, i + 1))}>Next</button>
            </div>
          </div>

          {steps.map((step, i) => {
            const isFocus = i === stepIdx
            return (
            <div className="expander" key={i} style={(!showAll && !isFocus) ? { opacity: 0.72 } : undefined}>
              <details open={showAll || isFocus}>
                <summary className="expander-header">
                  <span
                    className="badge"
                    style={{
                      marginRight: '0.625rem',
                      background: `${STEP_COLORS[step.operation] ?? 'var(--gray-500)'}22`,
                      color: STEP_COLORS[step.operation] ?? 'var(--gray-600)',
                      border: `1px solid ${STEP_COLORS[step.operation] ?? 'var(--gray-300)'}44`,
                    }}
                  >
                    {step.operation.replace(/_/g, ' ')}
                  </span>
                  Step {step.step_number}
                  {step.min_uncovered != null && (
                    <span style={{ color: 'var(--text-muted)', fontSize: '0.82rem', marginLeft: '0.5rem' }}>
                      (min uncovered = {fmt(step.min_uncovered)})
                    </span>
                  )}
                  {isFocus && !showAll ? <span style={{ marginLeft: '0.5rem', fontSize: '0.75rem', color: 'var(--brand-purple)' }}>(current)</span> : null}
                </summary>
                <div className="expander-body">
                  <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}><strong>Lecturer:</strong> {opNarration(step.operation)}</p>
                  <p style={{ marginBottom: '0.5rem', lineHeight: 1.8 }}><strong>What happened (solver trace):</strong> {step.explanation}</p>
                  {step.detailed && step.detailed !== step.explanation && (
                    <p style={{ margin: '0 0 0.5rem', fontSize: '0.86rem', color: 'var(--text-secondary)', lineHeight: 1.7 }}><strong>Detail:</strong> {step.detailed}</p>
                  )}

                  {step.min_uncovered != null && <p style={{ margin: '0 0 0.5rem', fontSize: '0.86rem' }}><strong>Smallest uncovered value:</strong> {fmt(step.min_uncovered)} (used for matrix adjustment).</p>}
                  {step.zero_positions?.length > 0 && <p style={{ margin: '0 0 0.5rem', fontSize: '0.86rem' }}><strong>Zero positions (trace):</strong> {step.zero_positions.map(([r,c]) => `${balRows[r]} / ${balCols[c]}`).join(', ')}</p>}

                  {step.matrix_before?.length > 0 && step.operation !== 'initial_matrix' && (
                    <>
                      <p style={{ margin: '0.25rem 0 0.25rem', fontWeight: 700, fontSize: '0.84rem' }}>Matrix before this step</p>
                      <DataTable columns={matrixCols} rows={step.matrix_before.map(matrixRow)} restrictedCells={restrictedCells} />
                    </>
                  )}

                  {step.matrix_after?.length > 0 && (
                    <>
                      <p style={{ margin: '0.6rem 0 0.25rem', fontWeight: 700, fontSize: '0.84rem' }}>{step.operation === 'initial_matrix' ? 'Initial matrix' : 'Matrix after this step'}</p>
                      <DataTable columns={matrixCols} rows={step.matrix_after.map(matrixRow)} restrictedCells={restrictedCells} />
                    </>
                  )}

                  {step.lines_covering_zeros?.length > 0 && (
                    <p style={{ marginTop: '0.5rem', fontSize: '0.86rem', lineHeight: 1.7 }}>
                      <strong>Covering lines (minimum):</strong>{' '}
                      {step.lines_covering_zeros.map((l) => `${l.type === 'row' ? `Row (${balRows[l.index]})` : `Column (${balCols[l.index]})`}`).join(', ')}.
                      {' '}If the number of lines equals the matrix size, we can make a complete assignment.
                    </p>
                  )}
                </div>
              </details>
            </div>
          )})}
        </>
      )}

      <div className="section-divider">Final Assignment</div>
      {hungarian.assignments?.length > 0 && (
        <div className="card card-green" style={{ marginBottom: '1rem' }}>
          <div className="table-wrap">
            <table className="data-table">
              <thead><tr><th>Worker / Resource</th><th>Assigned To</th><th>Cost</th></tr></thead>
              <tbody>
                {hungarian.assignments.map((a, i) => {
                  const rowName = a.row_name ?? `Row ${a.row + 1}`
                  const colName = a.col_name ?? `Col ${a.col + 1}`
                  const isDummy = (rowName ?? '').toLowerCase().includes('dummy') || (colName ?? '').toLowerCase().includes('dummy')
                  return (
                    <tr key={i} style={isDummy ? { opacity: 0.7 } : undefined}>
                      <td className={isDummy ? '' : 'fw-600'}>{rowName}</td>
                      <td>{colName}{isDummy ? ' (dummy)' : ''}</td>
                      <td style={{ color: 'var(--brand-blue)', fontWeight: 700 }}>{isDummy ? '0 (dummy)' : fmt(a.original_cost)}</td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
          {(() => {
            const objectiveLabel = result.objective_selection?.objective_label || 'Cost'
            return <p style={{ marginTop: '0.625rem', fontWeight: 700, fontSize: '0.95rem' }}>Total {String(objectiveLabel).toLowerCase()}: {fmt(hungarian.total_cost)}</p>
          })()}
        </div>
      )}

      <div className="section-divider">Final answer and verification</div>
      <div className="card card-green" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Final result</div>
        <p style={{ marginTop: 0, lineHeight: 1.8 }}>
          The best one-to-one assignment is: <strong>{assignments.map(a => `${a.row_name} ? ${a.col_name} (${fmt(a.original_cost)})`).join(', ') || 'See assignment table above'}</strong>.
        </p>
        <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
          <strong>Total {isMin ? 'cost' : 'value'} (from original matrix):</strong> {fmt(total)}.
          This satisfies the one-to-one rule: each worker/resource gets one task and each task gets one worker/resource.
        </p>
      </div>

      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">What you should remember</div>
        <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.8 }}>
          <li>Row reduction: subtract the smallest value in each row. Column reduction: subtract the smallest value in each column.</li>
          <li>Zeros show possible assignment positions; choose independent zeros (one per row/column).</li>
          <li>If you cannot assign all tasks, cover zeros with minimum lines and adjust the matrix using the smallest uncovered value.</li>
          <li>Always calculate the final total using the original cost/value matrix, not the reduced matrix.</li>
        </ul>
      </div>

      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Common exam mistakes</div>
        <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.8 }}>
          <li>Forgetting column reduction after row reduction.</li>
          <li>Choosing dependent zeros (two in same row/column).</li>
          <li>Using the reduced matrix instead of the original matrix to compute final total cost.</li>
          <li>Not handling an unbalanced (rectangular) matrix with a dummy row/column when needed.</li>
        </ul>
      </div>

      <div className="section-divider">Event Log</div>
      {hungarian.events?.length > 0 ? (
        hungarian.events.map((evt, i) => (
          <div className="expander" key={i}>
            <details>
              <summary className="expander-header">{evt.description}</summary>
              <div className="expander-body">{evt.explanation}</div>
            </details>
          </div>
        ))
      ) : (
        <p style={{ color: 'var(--text-muted)' }}>No events recorded.</p>
      )}
    </div>
  )
}

export default Assignment
