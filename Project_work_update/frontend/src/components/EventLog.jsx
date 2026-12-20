const fmt = (v) => {
  const n = Number(v)
  if (!Number.isFinite(n)) return v == null ? '' : String(v)
  return n.toLocaleString(undefined, {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  })
}

const asText = (v) => (v == null ? '' : String(v))

const operationOf = (evt) => asText(evt?.operation || evt?.type || 'event')

const humanizeOperation = (operation) =>
  operation
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (ch) => ch.toUpperCase())

const isAssignment = (problemType) => /assignment/i.test(String(problemType || ''))

const isFinalComplete = (evt) =>
  Object.prototype.hasOwnProperty.call(evt || {}, 'has_alternative_optima') ||
  Object.prototype.hasOwnProperty.call(evt || {}, 'zero_supply_sources') ||
  /solved successfully/i.test(asText(evt?.explanation))

const routeFromCell = (cell, rowNames, colNames, problemType) => {
  if (!Array.isArray(cell) || cell.length < 2) return ''
  const r = Number(cell[0]) - 1
  const c = Number(cell[1]) - 1
  if (!Number.isInteger(r) || !Number.isInteger(c)) return ''
  const rowWord = isAssignment(problemType) ? 'Worker' : 'Source'
  const colWord = isAssignment(problemType) ? 'Job' : 'Destination'
  const row = rowNames?.[r] ?? `${rowWord} ${r + 1}`
  const col = colNames?.[c] ?? `${colWord} ${c + 1}`
  return `${row} to ${col}`
}

const phaseOf = (evt, problemType) => {
  const op = operationOf(evt)
  if (op === 'objective' || op === 'balancing') return 'Setup'
  if (op === 'complete') return isFinalComplete(evt) ? 'Result' : 'Starting plan'
  if (
    op === 'start_optimization' ||
    op === 'iteration' ||
    op === 'degeneracy' ||
    op === 'optimality_reached' ||
    op === 'optimization'
  ) {
    return 'Improvement'
  }
  if (op === 'allocation') return 'Starting plan'
  return isAssignment(problemType) ? 'Solving' : 'Setup'
}

const titleOf = (evt, problemType, rowNames, colNames) => {
  const op = operationOf(evt)

  if (!isAssignment(problemType)) {
    if (op === 'objective') return 'Objective recorded'
    if (op === 'balancing') {
      return evt?.action === 'no_change'
        ? 'Supply and demand checked'
        : 'Dummy added to balance the problem'
    }
    if (op === 'start') return 'Starting plan started'
    if (op === 'allocation') {
      const route = routeFromCell(evt?.cell, rowNames, colNames, problemType)
      return `Allocated ${fmt(evt?.quantity)} units${route ? `: ${route}` : ''}`
    }
    if (op === 'complete') {
      return isFinalComplete(evt) ? 'Solve completed' : 'Starting plan completed'
    }
    if (op === 'start_optimization') return 'Cost-saving check started'
    if (op === 'iteration') {
      const saving = Number(evt?.cost_reduction)
      return `Transfer ${fmt(evt?.iteration)} applied${
        Number.isFinite(saving) && saving > 0 ? ` — saved ${fmt(saving)}` : ''
      }`
    }
    if (op === 'degeneracy') {
      return `Tie handled after transfer ${fmt(evt?.iteration)}`
    }
    if (op === 'optimality_reached') return 'Final cost check completed'
    if (op === 'optimization') return 'Recommended plan recorded'
    return humanizeOperation(op)
  }

  if (op === 'start') return 'Hungarian check started'
  if (op === 'row_reduction') return 'Row check completed'
  if (op === 'column_reduction') return 'Column check completed'
  if (op === 'cover_zeros') return 'Possible assignments covered'
  if (op === 'matrix_adjustment') return `Working values adjusted by ${fmt(evt?.min_uncovered)}`
  if (op === 'complete') return 'Solve completed'
  return humanizeOperation(op)
}

const detailOf = (evt, problemType, rowNames, colNames) => {
  const op = operationOf(evt)
  const explanation = asText(evt?.explanation || evt?.concise || evt?.detailed)

  if (!isAssignment(problemType)) {
    if (op === 'degeneracy') {
      const routes = Array.isArray(evt?.epsilon_cells) ? evt.epsilon_cells.join(', ') : ''
      return (
        `A transfer left a route with zero units at the same time as another limit was reached` +
        `${routes ? ` (${routes})` : ''}. The solver kept a zero-unit placeholder so the remaining routes could still be checked.`
      )
    }
    if (op === 'optimality_reached') {
      const checked = evt?.candidates_evaluated
      const cost = evt?.current_cost
      const alternatives = evt?.has_alternative_optima
        ? ' An equally good alternative route also exists.'
        : ''
      return (
        `The solver checked ${checked != null ? fmt(checked) : 'all'} unused route(s). ` +
        `No further transfer lowers the total cost${
          cost != null ? `, which stays at ${fmt(cost)}` : ''
        }.${alternatives}`
      )
    }
    if (op === 'allocation' && !explanation) {
      const route = routeFromCell(evt?.cell, rowNames, colNames, problemType)
      return `The solver allocated ${fmt(evt?.quantity)} units${route ? ` to ${route}` : ''}.`
    }
    return explanation || asText(evt?.concise) || asText(evt?.detailed)
  }

  if (op === 'cover_zeros') {
    if (evt?.optimal_possible === true) {
      return (
        `The solver covered every possible lowest-cost assignment with ${fmt(evt?.num_lines)} line(s). ` +
        `That equals the number of workers and jobs, so a complete assignment is available.`
      )
    }
    return (
      `The solver needed ${fmt(evt?.num_lines)} line(s), which is fewer than the number of workers and jobs. ` +
      `The working values need one more adjustment before a complete assignment is available.`
    )
  }
  if (op === 'matrix_adjustment') {
    return (
      `The solver shifted the working values by ${fmt(evt?.min_uncovered)} to create new low-cost choices. ` +
      `The real cost figures were not changed.`
    )
  }
  return explanation || asText(evt?.concise) || asText(evt?.detailed)
}

export default function EventLog({
  events,
  problemType = 'Transportation',
  rowNames = [],
  colNames = [],
}) {
  const list = Array.isArray(events) ? events : []

  return (
    <div className="card">
      <div className="card-title">Event log</div>
      {list.length === 0 ? (
        <p style={{ marginTop: 0, color: 'var(--text-muted)' }}>No events recorded.</p>
      ) : (
        <>
          <p style={{ marginTop: 0, lineHeight: 1.8 }}>
            This is the chronological record of what the solver did. Open an entry for the plain-language reason.
          </p>
          <div className="event-log-list">
            {list.map((evt, i) => (
              <details className="expander event-log-item" key={`${operationOf(evt)}-${i}`}>
                <summary className="expander-header">
                  <span className="event-log-index">{i + 1}</span>
                  <span className="event-log-title">{titleOf(evt, problemType, rowNames, colNames)}</span>
                  <span className="event-log-phase">{phaseOf(evt, problemType)}</span>
                </summary>
                <div className="expander-body">
                  <p style={{ margin: 0, lineHeight: 1.8 }}>{detailOf(evt, problemType, rowNames, colNames)}</p>
                </div>
              </details>
            ))}
          </div>
        </>
      )}
    </div>
  )
}
