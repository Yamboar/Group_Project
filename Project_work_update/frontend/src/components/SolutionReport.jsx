import DataTable from './DataTable.jsx'
import { fmtUnit } from '../utils/units.js'

/*
 * Management-facing report for a solved Transportation or Assignment problem.
 *
 * This component only presents data produced by the existing solver response
 * (`result`) and its deterministic explanation (`explanation.business_report`).
 * It does not calculate a solution, run another method, or hold sample figures.
 */

const num = (v) => {
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}

const fmt = (v, digits = 2) =>
  num(v).toLocaleString(undefined, {
    minimumFractionDigits: 0,
    maximumFractionDigits: digits,
  })

const sum = (values) => values.reduce((total, v) => total + num(v), 0)

const isDummy = (name) => /dummy/i.test(String(name ?? ''))

const capitalise = (text) => {
  const s = String(text || '')
  return s ? s.charAt(0).toUpperCase() + s.slice(1) : s
}

function valueLabelFor(result, report, isTP) {
  const obj = result?.objective_selection
  const raw = obj?.value_type ?? report?.value_label
  const fallback = isTP
    ? 'cost'
    : (/max/i.test(result?.problem?.problem_type || '') ? 'profit' : 'cost')
  if (raw === 'other') return String(obj?.other_description || 'value').trim() || 'value'
  if (raw && raw !== 'none') return String(raw)
  return fallback
}

function unitForReport(result, label) {
  if (result?.objective_selection?.value_type) {
    const explicit = result.objective_selection
    if (explicit.value_type === 'other') {
      return explicit.other_description || ''
    }
    const known = { cost: 'GHS', profit: 'GHS', revenue: 'GHS', time: 'hrs', distance: 'km' }
    return known[explicit.value_type] || ''
  }
  const l = String(label).toLowerCase()
  if (/cost|profit|revenue|price/.test(l)) return 'GHS'
  if (/time|hour/.test(l)) return 'hrs'
  if (/distance|km/.test(l)) return 'km'
  return ''
}

function transportationPlan(result, balanced) {
  const allocation = result?.optimized_solution?.allocation || result?.initial_solution?.allocation
  if (!allocation) return { real: [], dummy: [] }

  const sourceNames = balanced?.source_names || result?.problem?.source_names || []
  const destNames = balanced?.dest_names || result?.problem?.dest_names || []
  const matrix = balanced?.cost_matrix || result?.problem?.cost_matrix || []
  const real = []
  const dummy = []

  allocation.forEach((row, i) => {
    row.forEach((quantityRaw, j) => {
      const quantity = num(quantityRaw)
      if (quantity <= 1e-9) return
      const from = sourceNames[i] || `Source ${i + 1}`
      const to = destNames[j] || `Destination ${j + 1}`
      const rawCost = matrix[i]?.[j]
      const unitCost = rawCost == null ? null : num(rawCost)
      const entry = {
        from,
        to,
        quantity,
        unit_cost: unitCost,
        line_cost: unitCost == null ? null : unitCost * quantity,
        is_dummy: isDummy(from) || isDummy(to),
      }
      ;(entry.is_dummy ? dummy : real).push(entry)
    })
  })
  return { real, dummy }
}

function assignmentPlan(result) {
  const assignments = result?.result?.assignments || []
  const real = []
  const dummy = []
  assignments.forEach((a) => {
    const worker = a.row_name || `Resource ${num(a.row) + 1}`
    const task = a.col_name || `Task ${num(a.col) + 1}`
    const cost = a.original_cost == null ? null : num(a.original_cost)
    const entry = {
      worker,
      task,
      cost,
      is_dummy: Boolean(a.is_dummy) || isDummy(worker) || isDummy(task),
    }
    ;(entry.is_dummy ? dummy : real).push(entry)
  })
  return { real, dummy }
}

function groupTotals(rows, keyField, valueField) {
  const totals = new Map()
  rows.forEach((row) => {
    const key = row[keyField]
    totals.set(key, (totals.get(key) || 0) + num(row[valueField]))
  })
  return Array.from(totals.entries()).map(([name, value]) => ({ name, value }))
}

function Kpi({ icon, label, value, tone }) {
  return (
    <div className={`stat-card report-kpi${tone ? ` stat-card-${tone}` : ''}`}>
      <div className="stat-icon">{icon}</div>
      <div className="stat-value">{value}</div>
      <div className="stat-label">{label}</div>
    </div>
  )
}

function BulletList({ items }) {
  if (!items || items.length === 0) return null
  return (
    <ul className="report-list">
      {items.map((text, i) => <li key={i}>{text}</li>)}
    </ul>
  )
}

export default function SolutionReport({ problemType, result, explanation, onOpenSteps }) {
  if (!result) return null

  if (!result.success) {
    return (
      <div className="alert alert-error">
        <span className="alert-icon">❌</span>
        {(result.errors || []).join('; ') || 'This problem could not be solved with the information provided.'}
      </div>
    )
  }

  const isTP = problemType !== 'Assignment'
  const report = explanation?.business_report || {}
  const balanced = result.balanced_problem || {}
  const problem = result.problem || balanced.original_problem || {}
  const objective = result.objective_selection || {}
  const verificationPassed = result.verification?.passed === true

  const label = valueLabelFor(result, report, isTP)
  const unit = unitForReport(result, label)
  const money = (v) => fmtUnit(v, unit)
  const isMaximise = /max/i.test(String(
    objective?.resolved_direction || objective?.intent || result?.problem?.problem_type || '',
  ))
  const bestWord = isMaximise ? 'higher' : 'lower'
  const bestLabel = isMaximise ? 'highest' : 'lowest'

  const source = isTP
    ? transportationPlan(result, balanced)
    : assignmentPlan(result)
  const plan = report.recommended_plan?.length
    ? report.recommended_plan
    : source.real
  const dummyPlan = (isTP
    ? report.dummy_allocations
    : report.dummy_assignments) ?? source.dummy

  const initialCost = isTP
    ? (report.initial_total ?? result.initial_solution?.total_cost ?? 0)
    : null
  const finalCost = num(
    report.final_total ?? result.final_cost ??
    (isTP
      ? (result.optimized_solution?.total_cost ?? result.initial_solution?.total_cost ?? 0)
      : (result.result?.original_total_cost ?? result.result?.total_cost ?? 0)),
  )
  const wasOptimized = isTP
    ? Boolean(result.optimized_solution || report.optimized)
    : Boolean(result.result)
  const verifiedOptimal = wasOptimized && verificationPassed && (
    isTP
      ? (result.optimized_solution?.is_optimal === true || report.is_optimal === true)
      : (result.result?.is_optimal === true || report.is_optimal === true)
  )

  const improvementRaw = isTP
    ? (report.improvement ?? (wasOptimized ? num(initialCost) - finalCost : 0))
    : 0
  const savings = wasOptimized && improvementRaw > 1e-6 ? improvementRaw : 0
  const savingsPercent = savings > 0 && num(initialCost) > 0
    ? (savings / num(initialCost)) * 100
    : 0

  // Original (pre-balancing) problem figures, not the balanced working table.
  const available = sum(problem.supply?.length ? problem.supply : (balanced.original_problem?.supply || []))
  const required = sum(problem.demand?.length ? problem.demand : (balanced.original_problem?.demand || []))
  const distributed = isTP ? sum(plan.map((p) => p.quantity)) : 0
  const unused = isTP
    ? sum(dummyPlan.filter((d) => isDummy(d.to) && !isDummy(d.from)).map((d) => d.quantity))
    : 0
  const unmet = isTP
    ? sum(dummyPlan.filter((d) => isDummy(d.from) && !isDummy(d.to)).map((d) => d.quantity))
    : 0

  const originalRows = problem.row_names || balanced.original_problem?.row_names || []
  const originalCols = problem.col_names || balanced.original_problem?.col_names || []
  const resourceCount = originalRows.length || num(problem.num_rows)
  const taskCount = originalCols.length || num(problem.num_cols)
  const alternatives = num(result.result?.number_of_optimal_assignments)

  const status = !verificationPassed
    ? { text: 'Review required', cls: 'badge-orange' }
    : verifiedOptimal
      ? { text: 'Verified best total', cls: 'badge-green' }
      : { text: 'Best identified', cls: 'badge-blue' }

  /* ── Executive summary ─────────────────────────────── */
  let summary
  if (isTP) {
    const shown = plan.slice(0, 4).map((p) => `${fmt(p.quantity)} units from ${p.from} to ${p.to}`)
    let routeText = shown.join('; ')
    if (plan.length > 4) routeText += ` and ${plan.length - 4} more route${plan.length - 4 === 1 ? '' : 's'}`
    const opening = routeText
      ? `The recommended plan sends ${routeText}.`
      : 'No real shipments are required under this plan.'
    summary = `${opening} It meets the stated destination requirements from the available supply at a total ${label} of ${money(finalCost)}.`
  } else {
    const shown = plan.slice(0, 4).map((p) => `${p.worker} to ${p.task}`)
    let pairText = shown.join(', ')
    if (plan.length > 4) pairText += ` and ${plan.length - 4} more`
    summary = `The recommended plan assigns ${pairText || 'no real tasks'}. It gives a total ${label} of ${money(finalCost)} based on the figures provided, with each resource matched to one task.`
  }

  let statusSentence
  if (verifiedOptimal) {
    statusSentence = `The analysis confirmed that no other arrangement gives a ${bestWord} total for the figures supplied.`
  } else if (wasOptimized) {
    statusSentence = `The check completed did not confirm a ${bestWord} total, so this is the best arrangement identified so far.`
  } else {
    statusSentence = isTP
      ? `No improvement check was run, so this plan has not been confirmed as the ${bestLabel}-total arrangement.`
      : `This result has not been confirmed as the ${bestLabel}-total arrangement.`
  }
  summary += ` ${statusSentence}`
  if (isTP && unused > 0) summary += ` ${fmt(unused)} units of supply remain unused.`
  if (isTP && unmet > 0) summary += ` ${fmt(unmet)} units of demand cannot be covered by the available supply.`

  /* ── Why this plan was recommended ─────────────────── */
  const why = []
  if (isTP) {
    why.push(verificationPassed
      ? 'The plan sends the available supply to the destinations that need it without exceeding any source or destination limit.'
      : 'The plan was checked against the supplied limits; review the verification notice before acting on it.')
    why.push(`The quantities on each route were set to meet the destination requirements while keeping the combined ${label} at ${money(finalCost)} for the figures entered.`)
    if (plan.length > 0) {
      const routesWithCost = plan.filter((p) => p.line_cost != null)
      if (routesWithCost.length > 0) {
        const largest = routesWithCost.reduce((a, b) => (num(b.line_cost) > num(a.line_cost) ? b : a))
        why.push(`The largest cost movement is ${fmt(largest.quantity)} units from ${largest.from} to ${largest.to}, contributing ${money(largest.line_cost)} of the total.`)
      } else {
        const largestQty = plan.reduce((a, b) => (num(b.quantity) > num(a.quantity) ? b : a))
        why.push(`The largest movement is ${fmt(largestQty.quantity)} units from ${largestQty.from} to ${largestQty.to}.`)
      }
    }
    if (savings > 0) {
      why.push(`Compared with the starting arrangement, this plan lowers the total ${label} by ${money(savings)} (${fmt(savingsPercent, 1)}%).`)
    }
  } else {
    why.push(verificationPassed
      ? (dummyPlan.length > 0
        ? `Each real task is filled by one resource, and no resource takes more than one assignment; ${fmt(dummyPlan.length, 0)} balancing entr${dummyPlan.length === 1 ? 'y covers' : 'ies cover'} the difference in size.`
        : `Each of the ${resourceCount || plan.length} resources is matched to one task, and each task is filled by one resource, with no overlaps.`)
      : 'The result did not pass the one-to-one check, so review it before acting on it.')
    why.push(`The selected pairings keep the combined ${label} at ${money(finalCost)} for the values entered.`)
    if (alternatives > 1) {
      why.push(`${fmt(alternatives, 0)} different pairings achieve the same total ${label}; the plan shown is one of them.`)
    }
  }
  if (!verifiedOptimal) {
    why.push(`Because the ${bestLabel}-total check was not completed, management should review this arrangement before treating it as final.`)
  }

  /* ── Key findings ──────────────────────────────────── */
  const findings = []
  if (isTP) {
    findings.push(verificationPassed
      ? 'All destination requirements are satisfied by the recommended plan.'
      : 'The result did not pass the requirement check; review it before use.')
    findings.push(unused > 0
      ? `${fmt(unused)} units of available supply remain unused.`
      : 'All available supply is used.')
    if (unmet > 0) findings.push(`${fmt(unmet)} units of demand cannot be met with the available supply.`)
    findings.push(`${fmt(plan.length, 0)} route${plan.length === 1 ? '' : 's'} are used to deliver the plan.`)
    const bySource = groupTotals(plan, 'from', 'quantity')
    const byDest = groupTotals(plan, 'to', 'quantity')
    if (bySource.length > 0) {
      const top = bySource.reduce((a, b) => (b.value > a.value ? b : a))
      findings.push(`${top.name} sends the largest quantity (${fmt(top.value)} units).`)
    }
    if (byDest.length > 0) {
      const top = byDest.reduce((a, b) => (b.value > a.value ? b : a))
      findings.push(`${top.name} receives the largest quantity (${fmt(top.value)} units).`)
    }
    if (dummyPlan.length > 0) findings.push('A dummy entry was used to balance the totals; it is an accounting adjustment, not a real shipment.')
    findings.push(verifiedOptimal
      ? `No ${bestWord} total ${label} was found for the figures supplied.`
      : `The ${bestLabel} total ${label} was not confirmed by the analysis.`)
  } else {
    findings.push(verificationPassed
      ? 'Every task is assigned to one resource, and no resource is assigned twice.'
      : 'The one-to-one assignment check did not pass; review the result before use.')
    findings.push(`${fmt(plan.length, 0)} real assignment${plan.length === 1 ? '' : 's'} cover ${fmt(taskCount || plan.length, 0)} task${taskCount === 1 ? '' : 's'}.`)
    if (dummyPlan.length > 0) findings.push('Dummy rows/columns were used only to balance the table; they are not real resources or tasks.')
    if (alternatives > 1) findings.push(`${fmt(alternatives, 0)} arrangements give the same total ${label}.`)
    findings.push(verifiedOptimal
      ? `No ${bestWord} total ${label} was found for the figures supplied.`
      : `The ${bestLabel} total ${label} was not confirmed by the analysis.`)
  }

  /* ── Management considerations ────────────────────── */
  const considerations = [
    'Confirm that the figures entered are current and accurate before adopting this recommendation.',
  ]
  const restrictedCount = (result.problem?.restricted_cells || []).length
  if (restrictedCount > 0) {
    considerations.push(`${restrictedCount} ${isTP ? 'route' : 'assignment'}${restrictedCount === 1 ? ' was' : 's were'} marked unavailable and excluded from the plan.`)
  }
  // Keep management-facing text free of algorithm/calculation terminology.
  const internalTerms = /north-west|least cost|vogel|stepping stone|hungarian|objective function|reduced cost|opportunity cost|independent zeros|row reduction|column reduction/i
  const reported = (Array.isArray(report.limitations) ? report.limitations : [])
    .filter((item) => item && !internalTerms.test(item))
  reported.forEach((item) => {
    if (!considerations.includes(item)) considerations.push(item)
  })
  if (!verifiedOptimal && verificationPassed) {
    considerations.push(`An improvement check was not completed, so the arrangement has not been confirmed as the ${bestLabel}-total option.`)
  }
  if (isTP && dummyPlan.length > 0) {
    considerations.push(unused > 0
      ? `Supply and demand were not equal, so a dummy destination was added for calculation. The ${fmt(unused)} units recorded against it represent unused supply, not a physical delivery.`
      : unmet > 0
        ? `Demand was greater than supply, so a dummy source was added for calculation. The ${fmt(unmet)} units recorded against it represent demand that cannot be covered, not a real supplier.`
        : 'A dummy entry was added only to balance the calculation; it does not represent a real supplier, destination, or delivery.')
  }
  if (!isTP && dummyPlan.length > 0) {
    considerations.push('A dummy row or column was added only because the number of resources and tasks differed. It does not represent a real person, machine, vehicle, department, or task.')
  }
  if (!verificationPassed) {
    considerations.push('The verification check reported an issue; resolve it before using this plan for a decision.')
  }

  /* ── Management recommendation ─────────────────────── */
  let recommendation
  if (isTP) {
    recommendation = `Management may consider adopting this distribution because it meets the stated requirements from the available supply at a total ${label} of ${money(finalCost)}${savings > 0 ? `, which is ${money(savings)} below the starting arrangement` : ''}.`
  } else {
    recommendation = `Management may consider adopting this assignment because it matches resources to tasks at a total ${label} of ${money(finalCost)} while respecting the stated one-to-one requirement.`
  }
  recommendation += verifiedOptimal
    ? ` The arrangement was checked and no ${bestWord} total was found for the figures supplied.`
    : ` The ${bestLabel}-total check was not completed, so the figures and the arrangement should be reviewed first.`
  recommendation += ' This assumes the figures, quantities, and availability still reflect current operating conditions.'

  /* ── Tables ────────────────────────────────────────── */
  const lineCosts = isTP ? plan.map((p) => p.line_cost) : []
  const lineTotal = !isTP || lineCosts.every((v) => v != null) ? sum(lineCosts) : null
  const unitLabel = capitalise(label)

  const tpRows = plan.map((p) => [
    p.from,
    p.to,
    fmt(p.quantity),
    p.unit_cost == null ? '—' : money(p.unit_cost),
    p.line_cost == null ? '—' : money(p.line_cost),
  ])
  tpRows.push(['TOTAL', '', fmt(distributed), '', lineTotal == null ? '—' : money(lineTotal)])

  const apRows = plan.map((p) => [p.worker, p.task, p.cost == null ? '—' : money(p.cost)])
  apRows.push(['TOTAL', '', money(finalCost)])

  const sourceTotals = groupTotals(plan, 'from', 'quantity')
  const destTotals = groupTotals(plan, 'to', 'quantity')

  const decisionRationales = Array.isArray(report.decision_rationales) ? report.decision_rationales : []
  const overallStrategy = report.overall_strategy || ''
  const verificationInfo = report.verification_justification || null

  return (
    <div className="solution-report">
      <div className="card card-teal report-hero">
        <div className="report-hero-top">
          <div>
            <div className="report-eyebrow">
              Management report · {isTP ? 'Distribution' : 'Resource assignment'}
            </div>
            <h2 className="report-title">
              {isTP ? 'Recommended distribution plan' : 'Recommended assignment plan'}
            </h2>
          </div>
          <span className={`badge ${status.cls}`}>{status.text}</span>
        </div>
        <p className="report-summary">{summary}</p>
      </div>

      <section className="report-section">
        <h3 className="report-section-title">Key figures</h3>
        <div className="stat-grid report-kpis">
          {isTP ? (
            <>
              <Kpi icon="💰" label={`Total ${label} under this plan`} value={money(finalCost)} tone="purple" />
              <Kpi icon="📦" label="Quantity available" value={fmt(available)} tone="blue" />
              <Kpi icon="🎯" label="Quantity required" value={fmt(required)} tone="blue" />
              <Kpi icon="🚚" label="Quantity distributed" value={fmt(distributed)} tone="green" />
              <Kpi icon="🔁" label="Active routes" value={fmt(plan.length, 0)} tone="warm" />
              {unused > 0 && <Kpi icon="🏬" label="Unused supply" value={fmt(unused)} tone="warm" />}
              {unmet > 0 && <Kpi icon="⚠️" label="Demand not covered" value={fmt(unmet)} tone="warm" />}
              {savings > 0 && <Kpi icon="📉" label="Reduction from starting plan" value={money(savings)} tone="green" />}
            </>
          ) : (
            <>
              <Kpi icon="🏆" label={`Total ${label}`} value={money(finalCost)} tone="purple" />
              <Kpi icon="👥" label="Resources available" value={fmt(resourceCount, 0)} tone="blue" />
              <Kpi icon="📋" label="Tasks to fill" value={fmt(taskCount, 0)} tone="blue" />
              <Kpi icon="✅" label="Real assignments made" value={fmt(plan.length, 0)} tone="green" />
              {dummyPlan.length > 0 && <Kpi icon="⚖️" label="Balancing entries" value={fmt(dummyPlan.length, 0)} tone="warm" />}
            </>
          )}
        </div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Recommended plan</h3>
        <div className="card">
          {plan.length === 0 ? (
            <p className="text-muted" style={{ margin: 0 }}>
              No real {isTP ? 'shipments' : 'assignments'} are required in this plan.
            </p>
          ) : isTP ? (
            <DataTable
              columns={['Source / supplier', 'Destination', 'Quantity', `${unitLabel} per unit`, `Line ${label}`]}
              rows={tpRows}
            />
          ) : (
            <DataTable
              columns={['Resource', 'Task', unitLabel]}
              rows={apRows}
            />
          )}

          {isTP && plan.length > 0 && sourceTotals.length > 0 && destTotals.length > 0 && (
            <div className="grid-2 report-breakdown">
              <div>
                <div className="report-mini-title">Quantity by source</div>
                <DataTable
                  columns={['Source', 'Quantity']}
                  rows={sourceTotals.map((r) => [r.name, fmt(r.value)])}
                />
              </div>
              <div>
                <div className="report-mini-title">Quantity received by destination</div>
                <DataTable
                  columns={['Destination', 'Quantity']}
                  rows={destTotals.map((r) => [r.name, fmt(r.value)])}
                />
              </div>
            </div>
          )}

          {dummyPlan.length > 0 && (
            <p className="report-note">
              {isTP
                ? `Balancing entries: ${dummyPlan.map((d) => `${fmt(d.quantity)} units ${isDummy(d.from) ? `from ${d.from}` : `to ${d.to}`}`).join('; ')}. These are not real deliveries.`
                : `Balancing entries: ${dummyPlan.map((d) => `${d.worker} to ${d.task}`).join('; ')}. These are not real assignments.`}
            </p>
          )}
        </div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Decision rationale (why this decision?)</h3>
        <div className="card">
          <p className="text-muted" style={{ marginTop: 0, marginBottom: '1rem', lineHeight: 1.7 }}>
            Each item below explains one important decision made by the solver, using the actual values and recorded results for this problem.
            Select a decision to see what was chosen, why it was chosen, what influenced it, and how it affected the plan.
          </p>
          {decisionRationales.length === 0 ? (
            <p className="text-muted" style={{ margin: 0 }}>
              Decision-level trace details are not available for this result. The recommended plan above is still based on the solver's actual output.
            </p>
          ) : (
            <div className="decision-list">
              {decisionRationales.map((d) => (
                <details key={d.id} className="decision-card">
                  <summary className="decision-summary">
                    <span className="decision-summary-main">
                      <span className="decision-step">{d.kind === 'adjustment' ? 'Adjustment' : 'Decision'} {d.step}</span>
                      <span className="decision-title">{d.title}</span>
                    </span>
                    <span className="decision-summary-meta">
                      {d.quantity != null && <span className="badge badge-blue">{fmt(d.quantity)} units</span>}
                      {d.line_cost != null && <span className="badge badge-green">{money(d.line_cost)}</span>}
                      {d.kind === 'adjustment' && d.contribution && <span className="badge badge-green">cost changed</span>}
                    </span>
                  </summary>
                  <div className="decision-body">
                    <div className="decision-grid">
                      <div className="decision-block">
                        <div className="decision-label">What the system decided</div>
                        <p>{d.what}</p>
                      </div>
                      <div className="decision-block">
                        <div className="decision-label">Why this decision was made</div>
                        <p>{d.why}</p>
                      </div>
                      <div className="decision-block">
                        <div className="decision-label">Information that influenced it</div>
                        <BulletList items={d.influences || []} />
                      </div>
                      <div className="decision-block">
                        <div className="decision-label">Effect on the rest of the plan</div>
                        <p>{d.effect}</p>
                      </div>
                      <div className="decision-block decision-block-full">
                        <div className="decision-label">How it contributes to the overall result</div>
                        <p>{d.contribution}</p>
                        {d.evidence_source && <p className="decision-evidence">Evidence: {d.evidence_source}</p>}
                      </div>
                    </div>
                  </div>
                </details>
              ))}
            </div>
          )}
        </div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Overall strategy explanation</h3>
        <div className="card">
          <p style={{ margin: 0, lineHeight: 1.8 }}>
            {overallStrategy || 'The individual decisions above combine to satisfy the stated requirements and produce the final recommended arrangement.'}
          </p>
        </div>
      </section>

      <div className="grid-2">
        <section className="report-section">
          <h3 className="report-section-title">Why this plan was recommended</h3>
          <div className="card">
            <BulletList items={why} />
          </div>
        </section>

        <section className="report-section">
          <h3 className="report-section-title">Financial &amp; operational impact</h3>
          <div className="card card-blue">
            <div className="report-value-large">{money(finalCost)}</div>
            <div className="text-muted" style={{ marginBottom: '0.75rem' }}>
              Total {label} under the recommended plan
            </div>
            {isTP && savings > 0 && (
              <>
                <div className="report-compare">
                  <div className="report-compare-item">
                    <div className="report-compare-label">Starting plan</div>
                    <div className="report-compare-val">{money(initialCost)}</div>
                  </div>
                  <div className="report-compare-item">
                    <div className="report-compare-label">Recommended plan</div>
                    <div className="report-compare-val">{money(finalCost)}</div>
                  </div>
                  <div className="report-compare-item">
                    <div className="report-compare-label">Saved</div>
                    <div className="report-compare-val">{money(savings)} ({fmt(savingsPercent, 1)}%)</div>
                  </div>
                </div>
                <p style={{ margin: 0, lineHeight: 1.7 }}>
                  Adopting this plan reduces the total {label} by {money(savings)} compared with the starting arrangement, a {fmt(savingsPercent, 1)}% reduction.
                </p>
              </>
            )}
            {isTP && savings === 0 && wasOptimized && (
              <p style={{ margin: 0, lineHeight: 1.7 }}>
                The starting arrangement was already as good as the alternatives checked, so no reduction is available.
              </p>
            )}
            {isTP && !wasOptimized && (
              <p style={{ margin: 0, lineHeight: 1.7 }}>
                No earlier arrangement was available for a valid comparison, so no saving is reported.
              </p>
            )}
            {!isTP && alternatives > 1 && (
              <p style={{ margin: 0, lineHeight: 1.7 }}>
                {fmt(alternatives, 0)} arrangements achieve the same total {label}; the choice between them can be based on factors not captured in these figures.
              </p>
            )}
          </div>
        </section>
      </div>

      <section className="report-section">
        <h3 className="report-section-title">Verification and justification</h3>
        <div className="card">
          <BulletList items={(verificationInfo && verificationInfo.checks) || []} />
          {!verificationInfo && (
            <p style={{ margin: 0, lineHeight: 1.7 }}>
              {verificationPassed
                ? 'The result was checked against the problem requirements.'
                : 'Verification details are not available for this result.'}
            </p>
          )}
        </div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Key findings</h3>
        <div className="card"><BulletList items={findings} /></div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Management considerations</h3>
        <div className="card"><BulletList items={considerations} /></div>
      </section>

      <section className="report-section">
        <h3 className="report-section-title">Management recommendation</h3>
        <div className="card card-green">
          <p style={{ margin: 0, lineHeight: 1.8 }}>{recommendation}</p>
        </div>
      </section>

      <div className="report-foot">
        <span>
          The complete calculations and decision trail are available in the Steps tab.
        </span>
        {onOpenSteps && (
          <button className="btn btn-secondary btn-sm" onClick={onOpenSteps}>
            Open Steps tab
          </button>
        )}
      </div>
    </div>
  )
}