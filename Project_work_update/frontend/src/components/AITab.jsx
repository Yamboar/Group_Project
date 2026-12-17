import { useEffect, useRef, useState } from 'react'
import {
  explainAssignmentLLM,
  explainTransportationLLM,
  chatWithExplainer,
  getLLMStatus,
} from '../api/client.js'

function fmt(v) {
  const n = Number(v)
  if (!Number.isFinite(n)) return String(v ?? '')
  return n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 })
}

function BusinessReport({ report, problemType }) {
  if (!report) return null
  const isTP = problemType !== 'Assignment'
  const plan = report.recommended_plan || []
  const dummy = report.dummy_allocations || report.dummy_assignments || []

  return (
    <div>
      <div className="card card-teal" style={{ marginBottom: '1rem' }}>
        <div className="card-title">Executive summary</div>
        <p style={{ margin: 0, lineHeight: 1.8 }}>{report.executive_summary}</p>
      </div>

      {report.key_findings?.length > 0 && (
        <div className="card" style={{ marginBottom: '1rem' }}>
          <div className="card-title">Key findings</div>
          <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.75 }}>
            {report.key_findings.map((r, i) => <li key={i} style={{ marginBottom: '0.35rem' }}>{r}</li>)}
          </ul>
        </div>
      )}

      <div className="grid-2" style={{ marginBottom: '1rem' }}>
        <div className="card">
          <div className="card-title">Recommended decision</div>
          {plan.length === 0 ? (
            <p className="text-muted" style={{ margin: 0 }}>No real assignments/routes were required.</p>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{isTP ? 'From' : 'Worker / Resource'}</th>
                    <th>{isTP ? 'To' : 'Task / Job'}</th>
                    {isTP && <th>Quantity</th>}
                    <th>{isTP ? ('Cost per unit (' + (report.value_label || 'value') + ')') : ((report.value_label || 'Cost').charAt(0).toUpperCase() + (report.value_label || 'cost').slice(1))}</th>
                    {isTP && <th>Line total</th>}
                  </tr>
                </thead>
                <tbody>
                  {plan.map((r, i) => (
                    <tr key={i}>
                      <td>{isTP ? r.from : r.worker}</td>
                      <td>{isTP ? r.to : r.task}</td>
                      {isTP && <td>{fmt(r.quantity)}</td>}
                      <td>{r.unit_cost != null ? fmt(r.unit_cost) : (r.cost != null ? fmt(r.cost) : '-')}</td>
                      {isTP && <td>{r.line_cost != null ? fmt(r.line_cost) : '-'}</td>}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
          {dummy.length > 0 && (
            <p style={{ marginTop: '0.75rem', fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
              Note: {dummy.length} dummy {isTP ? 'allocation(s)' : 'assignment(s)'} were used only to balance the problem and do not represent real work.
            </p>
          )}
        </div>

        <div className="card">
          <div className="card-title">Why this is recommended</div>
          <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.75 }}>
            {(report.reasons || []).map((r, i) => <li key={i} style={{ marginBottom: '0.4rem' }}>{r}</li>)}
          </ul>
        </div>
      </div>

      <div className="grid-2" style={{ marginBottom: '1rem' }}>
        <div className="card">
          <div className="card-title">What this means in practice</div>
          <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.75 }}>
            {(report.practical_meaning || []).map((r, i) => <li key={i} style={{ marginBottom: '0.4rem' }}>{r}</li>)}
          </ul>
        </div>
        <div className="card">
          <div className="card-title">Assumptions and limitations</div>
          <ul style={{ margin: 0, paddingLeft: '1.1rem', lineHeight: 1.75, color: 'var(--text-secondary)' }}>
            {(report.limitations || []).map((r, i) => <li key={i} style={{ marginBottom: '0.4rem' }}>{r}</li>)}
          </ul>
        </div>
      </div>

      <div className="alert alert-info" style={{ marginBottom: '0.5rem', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '0.75rem', flexWrap: 'wrap' }}>
        <span>
          <span className="alert-icon">i</span>{' '}
          This report is generated from the actual solver result for this problem. For the full mathematical working (tables, formulas, and step-by-step calculations), open the <strong>Steps</strong> tab.
        </span>
        {onOpenSteps && <button className="btn btn-secondary btn-sm" onClick={onOpenSteps}>Open Steps tab</button>}
      </div>
    </div>
  )
}

function ExplanationColumn({ title, icon, explanation, accent, emptyText }) {
  if (!explanation) {
    return (
      <div className="card" style={{ minHeight: 160 }}>
        <div className="card-title">{icon} {title}</div>
        <p className="text-muted" style={{ margin: 0 }}>{emptyText}</p>
      </div>
    )
  }

  return (
    <div className="card" style={{ minHeight: 160, borderTop: `3px solid ${accent}` }}>
      <div className="card-title">{icon} {title}</div>
      <p style={{ marginTop: 0, lineHeight: 1.7 }}>{explanation.summary}</p>

      {explanation.key_decisions?.length > 0 && (
        <>
          <div className="form-label" style={{ marginTop: '0.75rem' }}>Key decisions</div>
          <ul style={{ margin: '0.25rem 0 0.75rem 1.1rem', padding: 0 }}>
            {explanation.key_decisions.map((d, i) => (
              <li key={i} style={{ marginBottom: '0.35rem' }}>{d}</li>
            ))}
          </ul>
        </>
      )}

      {explanation.optimality_reason && (
        <>
          <div className="form-label">Optimality</div>
          <p style={{ margin: '0.25rem 0 0', lineHeight: 1.7 }}>{explanation.optimality_reason}</p>
        </>
      )}

      <div style={{ marginTop: '0.75rem', display: 'flex', gap: '0.5rem', flexWrap: 'wrap' }}>
        <span className={`badge ${explanation.engine === 'llm' ? 'badge-green' : 'badge-orange'}`}>
          {explanation.engine === 'llm' ? 'LLM-generated' : 'Rule-based fallback'}
        </span>
        {explanation.grounding && (
          <span
            className={`badge ${explanation.grounding.passed ? 'badge-green' : 'badge-orange'}`}
            title={explanation.grounding.passed
              ? 'All numbers in the generated text were found in the solver trace, including the final cost.'
              : (explanation.grounding.missing_final_cost
                ? `The generated text does not state the solver's final cost (${explanation.grounding.expected_final_cost}).`
                : `Numbers not found in trace: ${(explanation.grounding.ungrounded_numbers || []).join(', ')}`)}
          >
            {explanation.grounding.passed ? 'Grounded' : 'Check grounding'}
          </span>
        )}
      </div>
      {explanation.engine !== 'llm' && explanation.engine_note && (
        <p className="text-muted" style={{ marginTop: '0.5rem', marginBottom: 0, fontSize: '0.8rem' }}>
          {explanation.engine_note === 'rate_limited'
            ? 'The AI provider rate limit was reached. Showing the verified explanation.'
            : (explanation.engine_note === 'invalid_response'
              ? 'The AI response could not be parsed. Showing the verified explanation.'
              : `The AI explainer was unavailable (${explanation.engine_note}). Showing the verified explanation.`)}
        </p>
      )}
    </div>
  )
}

function AITab({ problemType, payload, result, verifiedExplanation, aiExplanation, onAiExplanation, onOpenSteps }) {
  const [status, setStatus] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [messages, setMessages] = useState([])
  const [chatInput, setChatInput] = useState('')
  const [chatLoading, setChatLoading] = useState(false)
  const chatEndRef = useRef(null)

  useEffect(() => { getLLMStatus().then(setStatus).catch(() => setStatus(null)) }, [])
  useEffect(() => { chatEndRef.current?.scrollIntoView({ behavior: 'smooth' }) }, [messages, chatLoading])

  useEffect(() => {
    if (!result || !payload || aiExplanation) return
    let cancelled = false
    setLoading(true)
    setError('')
    const request = problemType === 'Assignment' ? explainAssignmentLLM(payload) : explainTransportationLLM(payload)
    request
      .then((data) => { if (!cancelled) onAiExplanation?.(data) })
      .catch((err) => {
        if (cancelled) return
        const detail = err.response?.data?.detail
        setError(typeof detail === 'string' ? detail : 'The AI explanation could not be generated. The business report above is still available.')
      })
      .finally(() => { if (!cancelled) setLoading(false) })
    return () => { cancelled = true }
  }, [problemType, payload, result, aiExplanation, onAiExplanation])

  const sendChat = async () => {
    const text = chatInput.trim()
    if (!text || !result || chatLoading) return
    const next = [...messages, { role: 'user', content: text }]
    setMessages(next)
    setChatInput('')
    setChatLoading(true)
    try {
      const data = await chatWithExplainer({ problem_type: problemType, solution: result, messages: next })
      setMessages([...next, { role: 'assistant', content: data.reply }])
    } catch (err) {
      const detail = err.response?.data?.detail
      setMessages([...next, { role: 'assistant', content: typeof detail === 'string' ? detail : 'The AI explainer could not be reached.' }])
    } finally {
      setChatLoading(false)
    }
  }

  const report = verifiedExplanation?.business_report

  return (
    <div>
      <div className="section-divider">Business explanation (from the actual result)</div>
      <BusinessReport report={report} problemType={problemType} />

      {!report && verifiedExplanation && (
        <div className="card" style={{ marginBottom: '1rem' }}>
          <div className="card-title">Summary</div>
          <p style={{ margin: 0, lineHeight: 1.7 }}>{verifiedExplanation.summary}</p>
        </div>
      )}

      <div className="section-divider">AI assistant (optional, grounded on the solver trace)</div>
      {status && (
        <div className={`alert ${status.enabled ? 'alert-info' : 'alert-warning'}`} style={{ marginBottom: '1rem' }}>
          <span className="alert-icon">{status.enabled ? 'AI' : 'i'}</span>
          <span>
            {status.enabled
              ? `AI explanations enabled (${status.provider} · ${status.model}). Generated strictly from the verified solver trace.`
              : 'The AI explainer is not configured. The business report above is fully available without it. Set LLM_API_KEY (or run Ollama) to enable AI wording and chat.'}
          </span>
        </div>
      )}

      {error && (
        <div className="alert alert-warning" style={{ marginBottom: '1rem' }}>
          <span className="alert-icon">!</span>
          <span>{error}</span>
        </div>
      )}

      <div className="grid-2">
        <ExplanationColumn
          title="Verified (rule-based)"
          icon="OK"
          accent="#22c55e"
          explanation={verifiedExplanation}
          emptyText="Re-solve the problem to regenerate the verified explanation."
        />
        <ExplanationColumn
          title="AI (LLM)"
          icon="AI"
          accent="#6366f1"
          explanation={loading ? null : aiExplanation}
          emptyText={loading ? 'Generating an explanation from the solver trace...' : 'No AI explanation yet.'}
        />
      </div>

      {loading && aiExplanation === null && (
        <div className="loading-box" style={{ marginTop: '1rem' }}>
          <span className="spinner spinner-dark" /> Asking the AI explainer...
        </div>
      )}

      <div className="card" style={{ marginTop: '1rem' }}>
        <div className="card-title">Ask about this solution</div>
        {!result ? (
          <p className="text-muted" style={{ margin: 0 }}>
            Solve a problem first, then ask follow-up questions grounded on its verified trace.
          </p>
        ) : (
          <>
            <div style={{ maxHeight: 320, overflowY: 'auto', border: '1px solid var(--border, #e5e7eb)', borderRadius: 8, padding: '0.75rem', marginBottom: '0.75rem' }}>
              {messages.length === 0 && (
                <p className="text-muted" style={{ margin: 0 }}>
                  Ask things like: "Why is this solution optimal?", "Why was that {problemType === 'Assignment' ? 'assignment' : 'route'} chosen?",
                  "What does degeneracy mean here?", or "What if demand increased?"
                </p>
              )}
              {messages.map((m, i) => (
                <div key={i} style={{ display: 'flex', justifyContent: m.role === 'user' ? 'flex-end' : 'flex-start', marginBottom: '0.5rem' }}>
                  <div style={{ maxWidth: '85%', padding: '0.5rem 0.75rem', borderRadius: 10, background: m.role === 'user' ? '#4f46e5' : 'var(--surface-2, #f3f4f6)', color: m.role === 'user' ? '#fff' : 'inherit', whiteSpace: 'pre-wrap' }}>
                    {m.content}
                  </div>
                </div>
              ))}
              {chatLoading && <p className="text-muted" style={{ margin: 0 }}>Thinking...</p>}
              <div ref={chatEndRef} />
            </div>
            <div style={{ display: 'flex', gap: '0.5rem' }}>
              <input
                className="form-control"
                value={chatInput}
                placeholder="Ask a follow-up question about this solution..."
                onChange={(e) => setChatInput(e.target.value)}
                onKeyDown={(e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendChat() } }}
                disabled={chatLoading}
              />
              <button className="btn btn-primary" onClick={sendChat} disabled={chatLoading || !chatInput.trim()}>Send</button>
            </div>
          </>
        )}
      </div>
    </div>
  )
}

export default AITab
