import { useState } from 'react'
import EditableMatrix from '../components/EditableMatrix.jsx'
import DataTable from '../components/DataTable.jsx'
import ObjectiveSelector from '../components/ObjectiveSelector.jsx'
import AITab from '../components/AITab.jsx'
import SolutionReport from '../components/SolutionReport.jsx'
import EventLog from '../components/EventLog.jsx'
import { solveTransportation, explainTransportation } from '../api/client.js'

const METHODS = [
  { id: 'nwc',    label: 'North-West Corner',      short: 'NWC',    icon: '↖️' },
  { id: 'lc',     label: 'Least Cost Method',       short: 'LC',     icon: '💰' },
  { id: 'vogel',  label: "Vogel's Approximation",   short: 'VAM',    icon: '📐' },
]

const METHOD_MAP = {
  nwc:   'North-West Corner Method',
  lc:    'Least Cost Method',
  vogel: "Vogel's Approximation Method",
}

const fmt = (v) =>
  Number(v).toLocaleString(undefined, {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  })

/* ───────── Main page ────────────────────────────── */
function Transportation() {
  const [tab, setTab] = useState('input')
  const [numSources, setNumSources] = useState(3)
  const [numDests,   setNumDests]   = useState(4)
  const [methodId,   setMethodId]   = useState('vogel')
  const [optimize,   setOptimize]   = useState(true)
  const [supply,     setSupply]     = useState([0, 0, 0])
  const [demand,     setDemand]     = useState([0, 0, 0, 0])
  const [costMatrix, setCostMatrix] = useState(() =>
    Array.from({ length: 3 }, () => Array(4).fill(0)),
  )
  const [restrictedMask, setRestrictedMask] = useState(() =>
    Array.from({ length: 3 }, () => Array(4).fill(false)),
  )
  const [result,      setResult]      = useState(null)
  const [explanation, setExplanation] = useState(null)
  const [lastPayload, setLastPayload] = useState(null)
  const [loading,     setLoading]     = useState(false)
  const [error,       setError]       = useState('')
  const [sourceNamesInput, setSourceNamesInput] = useState('')
  const [destNamesInput,   setDestNamesInput]   = useState('')
  const [objective,        setObjective]        = useState(null)

  const defaultSourceNames = Array.from({ length: numSources }, (_, i) => `S${i + 1}`)
  const defaultDestNames   = Array.from({ length: numDests },   (_, j) => `D${j + 1}`)

  const parseNames = (str, defaults) => {
    const parsed = str.split(',').map((s) => s.trim()).filter(Boolean)
    return parsed.length === defaults.length ? parsed : defaults
  }

  const sourceNames = parseNames(sourceNamesInput, defaultSourceNames)
  const destNames   = parseNames(destNamesInput, defaultDestNames)
  const totalSupply = supply.reduce((a, b) => a + Number(b || 0), 0)
  const totalDemand = demand.reduce((a, b) => a + Number(b || 0), 0)
  const isBalanced  = Math.abs(totalSupply - totalDemand) < 1e-9

  const changeNumSources = (val) => {
    const n = Math.min(20, Math.max(1, val))
    setNumSources(n)
    setSupply(Array.from({ length: n }, (_, i) => supply[i] ?? 0))
    setCostMatrix((prev) => {
      const next = prev.slice(0, n)
      while (next.length < n) next.push(Array(numDests).fill(0))
      return next
    })
    setRestrictedMask((prev) => {
      const next = prev.slice(0, n)
      while (next.length < n) next.push(Array(numDests).fill(false))
      return next
    })
  }

  const changeNumDests = (val) => {
    const n = Math.min(20, Math.max(1, val))
    setNumDests(n)
    setDemand(Array.from({ length: n }, (_, i) => demand[i] ?? 0))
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

    const method = METHOD_MAP[methodId]

    const restrictedCells = []
    costMatrix.forEach((row, r) =>
      row.forEach((_, c) => {
        if (restrictedMask[r]?.[c]) restrictedCells.push([r, c])
      }),
    )

    const payload = {
      cost_matrix: costMatrix.map((row) =>
        row.map((v) => {
          const s = String(v ?? '').trim()
          if (s === '' || Number.isNaN(Number(s))) return null
          return Number(v)
        }),
      ),
      supply:       supply.map((v) => Number(v)),
      demand:       demand.map((v) => Number(v)),
      method,
      optimize,
      source_names: sourceNames,
      dest_names:   destNames,
      objective,
      restricted_cells: restrictedCells,
    }

    try {
      const data = await solveTransportation(payload)
      setResult(data)
      setLastPayload(payload)
      try {
        const expl = await explainTransportation(payload)
        setExplanation(expl)
      } catch { /* explanation is optional */ }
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
        msg = `Failed to solve. (HTTP ${status ?? 'unknown'})`
      }
      setError(msg)
    } finally {
      setLoading(false)
    }
  }

  const balanceRatio = totalDemand === 0 ? 0 : Math.min(totalSupply / totalDemand, 1)

  return (
    <div>
      {/* Page header */}
      <div className="page-header">
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', marginBottom: '0.35rem' }}>
          <span style={{ fontSize: '1.75rem' }}>🚚</span>
          <h1 className="page-title">
            <span className="page-title-gradient">Transportation</span> Problem Solver
          </h1>
        </div>
        <p className="page-subtitle">
          North-West Corner · Least Cost · Vogel's Approximation · Stepping Stone Optimization
        </p>
      </div>

      {/* Tabs */}
      <div className="tabs">
        {[
          { id: 'input',    label: '1 · Input',    icon: '📝' },
          { id: 'solution', label: '2 · Solution',  icon: '✅' },
          { id: 'details',  label: '3 · Steps',     icon: '🔍' },
          { id: 'ai',       label: '4 · Explanations', icon: '🤖' },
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

      {/* ─── INPUT TAB ─────────────────────────────── */}
      {tab === 'input' && (
        <div className="tab-content">
          {/* Dimensions */}
          <div className="card" style={{ marginBottom: '1.25rem' }}>
            <div className="card-title">📐 Problem Dimensions</div>
            <div className="grid-2">
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Sources (rows)</label>
                <input
                  type="number" className="form-control"
                  min="1" max="20" value={numSources}
                  onChange={(e) => changeNumSources(parseInt(e.target.value, 10) || 1)}
                />
              </div>
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Destinations (cols)</label>
                <input
                  type="number" className="form-control"
                  min="1" max="20" value={numDests}
                  onChange={(e) => changeNumDests(parseInt(e.target.value, 10) || 1)}
                />
              </div>
            </div>
          </div>

          {/* Objective selection */}
          <ObjectiveSelector mode="locked-min" onChange={setObjective} />

          {/* Cost matrix */}
          <div className="card">
            <div className="card-title">💰 Cost Matrix</div>
            <EditableMatrix
              rows={numSources} cols={numDests}
              rowNames={sourceNames} colNames={destNames}
              values={costMatrix} onChange={setCostMatrix}
              restricted={restrictedMask} onToggleRestricted={toggleRestricted}
            />
            {invalidCells.length > 0 && (
              <div className="alert alert-warning" style={{ marginTop: '0.75rem' }}>
                <span className="alert-icon">🚫</span>
                <span>
                  <strong>{invalidCells.length} cell{invalidCells.length === 1 ? '' : 's'} is blank or negative</strong> — costs must be 0 or more.{' '}
                  {invalidCells
                    .map(({ r, c }) => `${sourceNames[r] ?? `S${r + 1}`} → ${destNames[c] ?? `D${c + 1}`}`)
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
                <label className="form-label">Source names (comma-separated)</label>
                <input
                  className="form-control"
                  value={sourceNamesInput}
                  placeholder={defaultSourceNames.join(', ')}
                  onChange={(e) => setSourceNamesInput(e.target.value)}
                />
              </div>
              <div className="form-group" style={{ marginBottom: 0 }}>
                <label className="form-label">Destination names (comma-separated)</label>
                <input
                  className="form-control"
                  value={destNamesInput}
                  placeholder={defaultDestNames.join(', ')}
                  onChange={(e) => setDestNamesInput(e.target.value)}
                />
              </div>
            </div>
          </div>

          {/* Supply + Demand */}
          <div className="grid-2">
            <div className="card">
              <div className="card-title">📦 Supply</div>
              <div
                className="grid-auto"
                style={{ gridTemplateColumns: `repeat(${Math.min(numSources, 3)}, 1fr)` }}
              >
                {sourceNames.map((name, i) => (
                  <div className="form-group" key={i} style={{ marginBottom: '0.5rem' }}>
                    <label className="form-label-muted">{name}</label>
                    <input
                      type="number" className="form-control" min="0" step="any"
                      value={supply[i]}
                      onChange={(e) => {
                        const next = [...supply]; next[i] = e.target.value; setSupply(next)
                      }}
                    />
                  </div>
                ))}
              </div>
            </div>

            <div className="card">
              <div className="card-title">🎯 Demand</div>
              <div
                className="grid-auto"
                style={{ gridTemplateColumns: `repeat(${Math.min(numDests, 3)}, 1fr)` }}
              >
                {destNames.map((name, j) => (
                  <div className="form-group" key={j} style={{ marginBottom: '0.5rem' }}>
                    <label className="form-label-muted">{name}</label>
                    <input
                      type="number" className="form-control" min="0" step="any"
                      value={demand[j]}
                      onChange={(e) => {
                        const next = [...demand]; next[j] = e.target.value; setDemand(next)
                      }}
                    />
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* Balance indicator */}
          <div className="balance-indicator">
            <span className="balance-text">Supply: {fmt(totalSupply)}</span>
            <div className="balance-bar">
              <div
                className={`balance-fill ${isBalanced ? 'balance-fill-ok' : 'balance-fill-over'}`}
                style={{ width: `${Math.min(100, balanceRatio * 100)}%` }}
              />
            </div>
            <span className="balance-text">Demand: {fmt(totalDemand)}</span>
            <span className={`badge ${isBalanced ? 'badge-green' : 'badge-orange'}`}>
              {isBalanced ? '✓ Balanced' : 'Unbalanced'}
            </span>
          </div>

          {!isBalanced && totalSupply > 0 && totalDemand > 0 && (
            <div className="alert alert-warning">
              <span className="alert-icon">⚠️</span>
              {totalSupply > totalDemand
                ? `Supply exceeds demand by ${fmt(totalSupply - totalDemand)}. A dummy destination will be added automatically.`
                : `Demand exceeds supply by ${fmt(totalDemand - totalSupply)}. A dummy source will be added automatically.`}
            </div>
          )}

          {/* Method selector */}
          <div className="card" style={{ marginTop: '0.25rem' }}>
            <div className="card-title">⚙️ Solver Settings</div>

            <label className="form-label">Initial Solution Method</label>
            <div className="method-pills">
              {METHODS.map((m) => (
                <button
                  key={m.id}
                  className={`method-pill ${methodId === m.id ? 'selected' : ''}`}
                  onClick={() => setMethodId(m.id)}
                >
                  {m.icon} {m.label}
                </button>
              ))}
            </div>

            <label className="checkbox" style={{ marginTop: '1rem' }}>
              <input
                type="checkbox" checked={optimize}
                onChange={(e) => setOptimize(e.target.checked)}
              />
              Apply Stepping Stone optimization (recommended)
            </label>
          </div>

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
              ? <><span className="spinner" /> Solving...</>
              : invalidCells.length > 0
                ? '🚫 Resolve invalid cells before solving'
                : '🚀  Solve Transportation Problem'}
          </button>
        </div>
      )}

      {/* ─── SOLUTION TAB ─────────────────────────── */}
      {tab === 'solution' && (
        <div className="tab-content">
          {loading ? (
            <div className="loading-box">
              <span className="spinner spinner-dark" /> Solving...
            </div>
          ) : !result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Input your problem and click Solve to see results here.
            </div>
          ) : (
            <SolutionReport
              problemType="Transportation"
              result={result}
              explanation={explanation}
              onOpenSteps={() => setTab('details')}
            />
          )}
        </div>
      )}

      {/* ─── DETAILS TAB ──────────────────────────── */}
      {tab === 'details' && (
        <div className="tab-content">
          {loading ? (
            <div className="loading-box">
              <span className="spinner spinner-dark" /> Loading...
            </div>
          ) : !result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Solve a problem first to see step-by-step details.
            </div>
          ) : (
            <DetailsView result={result} />
          )}
        </div>
      )}
      {/* ─── AI EXPLANATION TAB ───────────────────── */}
      {tab === 'ai' && (
        <div className="tab-content">
          {!result ? (
            <div className="alert alert-info">
              <span className="alert-icon">ℹ️</span>
              Solve a problem first to see the business explanation and recommendations.
            </div>
          ) : (
            <AITab
              problemType="Transportation"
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
  const initial   = result.initial_solution
  const optimized = result.optimized_solution
  const problem   = result.balanced_problem || result.problem || {}
  const balancing = result.balancing || {}
  const namesR    = problem.source_names || []
  const namesC    = problem.dest_names   || []
  const supply    = problem.supply || []
  const demand    = problem.demand || []
  const costs     = problem.cost_matrix || []
  const srcName   = (r) => namesR[r] ?? `Source ${r + 1}`
  const dstName   = (c) => namesC[c] ?? `Destination ${c + 1}`
  const cellName  = (r, c) => `${srcName(r)} to ${dstName(c)}`
  const colHeader = ['Source / Destination', ...namesC.map((_, j) => dstName(j)), 'Supply']
  const method    = initial?.method || result.method || 'Transportation Method'

  const isVogel = /vogel/i.test(method)
  const isNWC   = /north/i.test(method)
  const isLC    = /least/i.test(method)

  const methodIntro = isNWC
    ? 'We will use the North-West Corner Method. This method starts at the top-left corner of the table and makes allocations step by step, moving across or down as supply or demand is used up. It is simple and gives a starting (feasible) solution.'
    : isLC
    ? 'We will use the Least Cost Method. This method looks for the cheapest available route first, allocates as much as possible there, then repeats with the next cheapest route. It usually gives a better starting solution than the North-West Corner Method.'
    : isVogel
    ? "We will use Vogel's Approximation Method (VAM). This method calculates a penalty for each row and column (the difference between the two smallest costs). A high penalty means choosing the wrong route there could be costly, so we prioritize that row/column. It usually gives a strong starting solution."
    : `We will use the ${method}.`

  const costTableRows = (costs || []).map((row, r) => [
    srcName(r),
    ...row.map((v) => Number(v)),
    supply[r] != null ? Number(supply[r]) : '-',
  ])
  const demandRow = ['Demand', ...demand.map((v) => Number(v)), '']

  const finalAlloc = (optimized?.allocation || initial?.allocation || [])
  const finalCost = result.final_cost ?? optimized?.total_cost ?? initial?.total_cost
  const initialCost = initial?.total_cost
  const states = initial?.intermediate_states || []
  const decisions = initial?.decisions || []
  const iterations = optimized?.iterations || []
  const finalChecks = (() => {
    const raw = optimized?.final_improvement_indices
    if (!raw) return []
    if (Array.isArray(raw)) {
      return raw.map((candidate, idx) => ({
        key: `${candidate.row ?? idx}-${candidate.col ?? idx}`,
        label: Number.isInteger(candidate.row) && Number.isInteger(candidate.col)
          ? cellName(candidate.row, candidate.col)
          : `Route ${idx + 1}`,
        wouldLower: Number(candidate.improvement_index) < -1e-9,
      }))
    }
    return Object.entries(raw).map(([key, value]) => {
      const match = String(key).match(/(\d+)\s*,\s*(\d+)/)
      return {
        key,
        label: match ? cellName(Number(match[1]) - 1, Number(match[2]) - 1) : key,
        wouldLower: Number(value) < -1e-9,
      }
    })
  })()

  const [showAll, setShowAll] = useState(false)
  const [stepIdx, setStepIdx] = useState(0)
  const totalSteps = decisions.length
  const currentDecision = decisions[stepIdx]
  const currentState = states[stepIdx]

  return (
    <div>
      <div className="section-divider">Examination-style question</div>
      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Question</div>
        <p style={{ marginTop: 0, lineHeight: 1.8 }}>
          The transportation table below shows the unit cost of moving goods from each source to each destination.
          The supply available at each source and the demand required at each destination are also given.
          Using the <strong>{method}</strong>{optimized ? ' and then improving the solution using the Stepping Stone Method' : ''}, determine a feasible distribution plan and calculate the total transportation cost{optimized ? ', then verify whether the solution is optimal' : ''}.
        </p>
        <div className="table-wrap">
          <DataTable
            columns={['Source / Destination', ...namesC.map((_, j) => dstName(j)), 'Supply']}
            rows={[...costTableRows, demandRow]}
          />
        </div>
      </div>

      <div className="card card-blue" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Lecturer's introduction</div>
        <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
          Let's read the question carefully. We are given <strong>{namesR.length}</strong> source(s) ({namesR.join(', ')}) and <strong>{namesC.length}</strong> destination(s) ({namesC.join(', ')}).
          Each number inside the table is the transportation cost per unit for that route. The last column shows supply (how much each source has), and the last row shows demand (how much each destination needs).
        </p>
        <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>{methodIntro}</p>
        <p style={{ margin: 0, lineHeight: 1.8 }}>
          <strong>Balance check:</strong> Total supply = {supply.reduce((a,b)=>a+Number(b||0),0)} and total demand = {demand.reduce((a,b)=>a+Number(b||0),0)}.
          {balancing.is_balanced ? ' Since supply equals demand, the problem is balanced, so we can solve it directly.' : ' Supply and demand are not equal, so a dummy row/column is added to balance the problem before solving. Dummy allocations mean unused supply or unmet demand (not real shipments).'}
        </p>
      </div>

      {decisions.length > 0 && (
        <>
          <div className="section-divider">Step-by-step solution ({method})</div>
          <div className="card" style={{ marginBottom: '0.75rem', padding: '0.85rem 1rem' }}>
            <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center', flexWrap: 'wrap' }}>
              <strong style={{ fontSize: '0.9rem' }}>Progress:</strong>
              <span style={{ color: 'var(--text-secondary)', fontSize: '0.88rem' }}>{totalSteps} allocation step(s){iterations.length ? ` + ${iterations.length} improvement iteration(s)` : ''}</span>
              <span style={{ flex: 1 }} />
              <button className="btn btn-secondary btn-sm" onClick={() => setShowAll(v => !v)}>{showAll ? 'Collapse all steps' : 'Expand all steps'}</button>
            </div>
            <div style={{ marginTop: '0.6rem', display: 'flex', gap: '0.5rem', alignItems: 'center', flexWrap: 'wrap' }}>
              <button className="btn btn-secondary btn-sm" disabled={stepIdx <= 0} onClick={() => setStepIdx(i => Math.max(0, i - 1))}>Previous</button>
              <span style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>Step {stepIdx + 1} of {totalSteps}</span>
              <button className="btn btn-secondary btn-sm" disabled={stepIdx >= totalSteps - 1} onClick={() => setStepIdx(i => Math.min(totalSteps - 1, i + 1))}>Next</button>
              <span style={{ fontSize: '0.8rem', color: 'var(--text-muted)' }}>(Use Previous/Next to focus one step, or Expand all to read like a full worked example.)</span>
            </div>
          </div>

          {decisions.map((d, i) => {
            const state = states[i]
            const unitCost = costs?.[d.row]?.[d.col]
            const lineCost = (unitCost != null && d.quantity != null) ? Number(unitCost) * Number(d.quantity) : null
            const totalSoFar = state?.total_cost_so_far ?? d.total_cost_so_far
            const isFocus = i === stepIdx
            return (
              <div className="expander" key={i} style={(!showAll && !isFocus) ? { opacity: 0.72 } : undefined}>
                <details open={showAll || isFocus}>
                  <summary className="expander-header">
                    <span style={{ color: 'var(--brand-purple)', marginRight: '0.5rem' }}>Step {i + 1}</span>
                    Allocate {fmt(d.quantity)} units: {cellName(d.row, d.col)}
                    {isFocus && !showAll ? <span style={{ marginLeft: '0.5rem', fontSize: '0.75rem', color: 'var(--brand-purple)' }}>(current)</span> : null}
                  </summary>
                  <div className="expander-body">
                    <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
                      <strong>Let's work on this step.</strong> We are considering route <strong>{cellName(d.row, d.col)}</strong>.
                      The unit cost on this route is <strong>{fmt(unitCost)}</strong> (from the cost table).
                    </p>

                    {isVogel && state && (state.row_penalties?.length > 0 || state.col_penalties?.length > 0) && (
                      <div style={{ margin: '0 0 0.75rem' }}>
                        <p style={{ margin: '0 0 0.35rem', lineHeight: 1.8 }}><strong>Penalty check (VAM):</strong> A penalty is the difference between the two smallest costs in a row/column. The highest penalty shows where a wrong choice would be most expensive.</p>
                        <div className="table-wrap">
                          <table className="data-table">
                            <thead><tr><th>Row penalties</th>{namesR.map((n, idx) => <th key={idx}>{n}</th>)}</tr></thead>
                            <tbody><tr><td>Penalty</td>{(state.row_penalties || []).map((v, idx) => <td key={idx}>{fmt(v)}</td>)}</tr></tbody>
                          </table>
                        </div>
                        <div className="table-wrap" style={{ marginTop: '0.4rem' }}>
                          <table className="data-table">
                            <thead><tr><th>Column penalties</th>{namesC.map((n, idx) => <th key={idx}>{n}</th>)}</tr></thead>
                            <tbody><tr><td>Penalty</td>{(state.col_penalties || []).map((v, idx) => <td key={idx}>{fmt(v)}</td>)}</tr></tbody>
                          </table>
                        </div>
                        <p style={{ margin: '0.35rem 0 0', fontSize: '0.84rem', color: 'var(--text-secondary)' }}>We pick the highest penalty, then choose the cheapest available route in that row/column.</p>
                      </div>
                    )}

                    <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
                      <strong>How much can we allocate?</strong> We take the smaller of what is left (available supply and available demand).
                      So, allocation = min(available supply, available demand) = <strong>{fmt(d.quantity)}</strong> units.
                    </p>
                    <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
                      <strong>Cost calculation for this route:</strong> {fmt(d.quantity)} × {fmt(unitCost)} = <strong>{fmt(lineCost)}</strong>.
                    </p>
                    <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
                      <strong>Why this decision (from solver trace):</strong> {d.explanation}
                    </p>
                    <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
                      <strong>What changes now?</strong> We reduce supply of {srcName(d.row)} and demand of {dstName(d.col)} by {fmt(d.quantity)}. Running total cost so far = <strong>{fmt(totalSoFar)}</strong>.
                    </p>

                    {state && (
                      <>
                        <p style={{ margin: '0.5rem 0 0.25rem', fontWeight: 700, fontSize: '0.85rem' }}>Table after Step {state.step} (current allocations)</p>
                        <DataTable
                          columns={colHeader.slice(0, -1)}
                          rows={state.allocation.map((row, r) => [srcName(r), ...row.map(Number)])}
                          highlightZeros
                        />
                        <p style={{ marginTop: '0.4rem', fontSize: '0.82rem', color: 'var(--text-secondary)' }}>
                          Remaining supply: {state.supply.map((v, idx) => `${srcName(idx)}=${fmt(v)}`).join(', ')} | Remaining demand: {state.demand.map((v, idx) => `${dstName(idx)}=${fmt(v)}`).join(', ')}
                        </p>
                      </>
                    )}
                  </div>
                </details>
              </div>
            )
          })}
        </>
      )}

      <div className="card" style={{ margin: '1rem 0' }}>
        <div className="card-title">Initial feasible solution (total cost)</div>
        <p style={{ marginTop: 0, lineHeight: 1.8 }}>
          Now let's add up the cost of every allocated route. Total cost = sum of (allocated units × unit cost) for all allocated routes.
        </p>
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>Route</th><th>Units</th><th>Unit cost</th><th>Route cost</th></tr></thead>
            <tbody>
              {decisions.map((d, i) => {
                const unitCost = costs?.[d.row]?.[d.col]
                const lineCost = (unitCost != null && d.quantity != null) ? Number(unitCost) * Number(d.quantity) : null
                return (
                  <tr key={i}>
                    <td>{cellName(d.row, d.col)}</td>
                    <td>{fmt(d.quantity)}</td>
                    <td>{fmt(unitCost)}</td>
                    <td>{fmt(lineCost)}</td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
        <p style={{ marginTop: '0.6rem', fontWeight: 700 }}>Initial total transportation cost = {fmt(initialCost)}</p>
      </div>

      {iterations.length > 0 && (
        <>
          <div className="section-divider">Cost-saving transfers (Stepping Stone check)</div>
          <div className="card card-blue" style={{ marginBottom: '1rem' }}>
            <div className="card-title">Why we check further</div>
            <p style={{ margin: 0, lineHeight: 1.8 }}>
              The starting plan meets all supply and demand, but it may not be the cheapest. For each unused route, the solver tests a small transfer between routes already in use. If the routes receiving more units cost less overall than the routes giving up units, the total cost falls. The best cost-saving transfer is applied and checked again.
            </p>
          </div>
          {iterations.map((it) => (
            <div className="expander" key={it.iteration}>
              <details open={showAll}>
                <summary className="expander-header">
                  <span style={{ color: 'var(--brand-blue)', marginRight: '0.5rem' }}>Iteration {it.iteration}</span>
                  Cost: {fmt(it.old_cost)} → <strong style={{ color: 'var(--brand-green)' }}>{fmt(it.new_cost)}</strong>
                </summary>
                <div className="expander-body">
                  {it.all_candidates_summary?.length > 0 && (
                    <div style={{ marginBottom: '0.75rem' }}>
                      <p style={{ margin: '0 0 0.35rem', fontWeight: 700 }}>Unused routes checked (from solver trace)</p>
                      <div className="table-wrap">
                        <table className="data-table">
                          <thead><tr><th>Route tested</th><th>What would happen</th><th>Applied?</th></tr></thead>
                          <tbody>
                            {it.all_candidates_summary.map((c, idx) => (
                              <tr key={idx}>
                                <td>{Array.isArray(c.cell) ? cellName((c.cell[0]||1)-1, (c.cell[1]||1)-1) : cellName(c.row, c.col)}</td>
                                <td style={{ fontSize: '0.82rem', lineHeight: 1.6 }}>{c.explanation || c.loop_display || ''}</td>
                                <td style={{ fontWeight: 700, color: c.selected ? 'var(--brand-green)' : 'var(--text-secondary)' }}>{c.selected ? 'Yes' : 'No'}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  )}

                  {it.best_candidate && (
                    <div className="card card-blue" style={{ marginBottom: '0.75rem', padding: '0.875rem' }}>
                      <p style={{ margin: '0 0 0.35rem' }}>
                        <strong>Transfer applied:</strong> {cellName(it.best_candidate.row, it.best_candidate.col)} | <strong>Units moved:</strong> {fmt(it.adjustment_quantity)} | <strong>Cost saving:</strong> {fmt(Math.abs(it.old_cost - it.new_cost))}
                      </p>
                      <p style={{ margin: '0 0 0.35rem', fontWeight: 700, fontSize: '0.84rem' }}>Routes adjusted:</p>
                      <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.35rem' }}>
                        {it.best_candidate.loop.slice(0, -1).map(([r,c], idx) => {
                          const adding = it.best_candidate.signs[idx] === '+'
                          return (
                            <span
                              key={idx}
                              style={{
                                fontSize: '0.8rem',
                                padding: '0.2rem 0.45rem',
                                borderRadius: '999px',
                                background: adding ? 'rgba(34,197,94,0.12)' : 'rgba(239,68,68,0.12)',
                                color: adding ? 'var(--brand-green)' : 'var(--danger)',
                                fontWeight: 700,
                              }}
                            >
                              {adding ? 'Add' : 'Take'} {fmt(it.adjustment_quantity)} at {cellName(r,c)}
                            </span>
                          )
                        })}
                      </div>
                    </div>
                  )}

                  <p style={{ margin: '0 0 0.35rem', lineHeight: 1.8 }}><strong>Why this transfer helps:</strong> {it.explanation}</p>
                  <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}><strong>Result:</strong> We moved {fmt(it.adjustment_quantity)} units between the routes shown above. Total cost changed from {fmt(it.old_cost)} to {fmt(it.new_cost)} — a saving of {fmt(Math.abs(it.old_cost - it.new_cost))}. This transfer was applied because it lowers cost.</p>

                  {it.old_allocation && (
                    <>
                      <p style={{ margin: '0.5rem 0 0.25rem', fontWeight: 700, fontSize: '0.85rem' }}>Allocation before iteration {it.iteration}</p>
                      <DataTable columns={colHeader.slice(0,-1)} rows={it.old_allocation.map((row, r) => [srcName(r), ...row.map(Number)])} highlightZeros />
                    </>
                  )}
                  {it.new_allocation && (
                    <>
                      <p style={{ margin: '0.75rem 0 0.25rem', fontWeight: 700, fontSize: '0.85rem' }}>Allocation after iteration {it.iteration}</p>
                      <DataTable columns={colHeader.slice(0,-1)} rows={it.new_allocation.map((row, r) => [srcName(r), ...row.map(Number)])} highlightZeros />
                    </>
                  )}
                  {it.degeneracy_after && <p style={{ marginTop: '0.5rem', fontSize: '0.84rem', color: 'var(--text-secondary)' }}><strong>Note:</strong> Degeneracy was detected after this iteration (solver trace).</p>}
                </div>
              </details>
            </div>
          ))}

          {finalChecks.length > 0 && (
            <div className="card" style={{ marginBottom: '1rem' }}>
              <div className="card-title">Final cost check</div>
              <p style={{ marginTop: 0, lineHeight: 1.8 }}>After the last transfer, the solver checked the unused routes again. None of them would lower the total cost, so this is the best plan for the costs and route limits you entered.</p>
              <div className="table-wrap">
                <table className="data-table">
                  <thead><tr><th>Unused route</th><th>Would adding units lower cost?</th></tr></thead>
                  <tbody>
                    {finalChecks.map((check) => (
                      <tr key={check.key}>
                        <td>{check.label}</td>
                        <td style={{ fontWeight: 700, color: check.wouldLower ? 'var(--danger)' : 'var(--brand-green)' }}>
                          {check.wouldLower ? 'Yes — but not applied' : 'No'}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </>
      )}

      <div className="section-divider">Final answer and verification</div>
      <div className="card card-green" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Final result</div>
        <p style={{ marginTop: 0, lineHeight: 1.8 }}>
          The final recommended distribution plan gives a total transportation cost of <strong>{fmt(finalCost)}</strong>.
          {optimized ? (Math.abs((initialCost||0) - (finalCost||0)) > 1e-9 ? ` This improved the initial cost of ${fmt(initialCost)} by ${fmt((initialCost||0)-(finalCost||0))}.` : ' The initial solution was already optimal, so no cost reduction was needed.') : ' No Stepping Stone improvement was run.'}
        </p>
        <p style={{ margin: '0 0 0.5rem', lineHeight: 1.8 }}>
          <strong>Optimality check:</strong> {result.optimized_solution?.explanation || result.optimality_status || 'See solution summary above.'}
        </p>
        <div className="table-wrap">
          <DataTable
            columns={colHeader.slice(0,-1)}
            rows={(finalAlloc || []).map((row, r) => [srcName(r), ...row.map(Number)])}
            highlightZeros
          />
        </div>
      </div>

      <div style={{ margin: '1rem 0' }}>
        <EventLog
          events={result.events}
          problemType="Transportation"
          rowNames={namesR}
          colNames={namesC}
        />
      </div>

      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">What you should remember</div>
        <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.8 }}>
          <li>Always check whether total supply equals total demand before solving; balance with a dummy if needed.</li>
          <li>For NWC, start at the top-left cell. For Least Cost, pick the cheapest eligible cell. For VAM, use penalties (difference between two smallest costs).</li>
          <li>Allocation at each step = min(remaining supply, remaining demand). Then update both.</li>
          <li>Total cost = sum of (allocation × unit cost) for every allocated route.</li>
          <li>Stepping Stone: if no unused route can lower total cost, the solver has reached the lowest-cost plan for the given costs and restrictions.</li>
        </ul>
      </div>

      <div className="card" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Common exam mistakes</div>
        <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.8 }}>
          <li>Forgetting to update remaining supply/demand after an allocation.</li>
          <li>Choosing the wrong "smallest" value when calculating VAM penalties.</li>
          <li>Using an invalid transfer path that would leave supply or demand out of balance.</li>
          <li>Adding costs without multiplying units by unit cost.</li>
          <li>Not checking the optimality condition after getting an initial feasible solution.</li>
        </ul>
      </div>
    </div>
  )
}

export default Transportation
