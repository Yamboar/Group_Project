import { useEffect, useRef, useState } from 'react'
import { chatWithExplainer, getLLMStatus } from '../api/client.js'

function fmt(v) {
  const n = Number(v)
  if (!Number.isFinite(n)) return String(v ?? '')
  return n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 })
}

function errorMessage(err) {
  if (err?.code === 'ECONNABORTED') {
    return 'The AI chatbot took too long to respond. Please try again.'
  }
  const status = err?.response?.status
  if (status === 429) {
    return 'The AI provider is rate limited right now. Please wait a moment and try again.'
  }
  const detail = err?.response?.data?.detail
  if (typeof detail === 'string') return detail
  if (detail && typeof detail === 'object' && detail.message) return detail.message
  if (status) return `The AI chatbot could not be reached (HTTP ${status}). Please try again.`
  return 'The AI chatbot could not be reached. Please try again.'
}

function BusinessReport({ report, problemType, onOpenSteps }) {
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

function AITab({ problemType, result, verifiedExplanation, onOpenSteps }) {
  const [status, setStatus] = useState(null)
  const [messages, setMessages] = useState([])
  const [chatInput, setChatInput] = useState('')
  const [chatLoading, setChatLoading] = useState(false)
  const [chatError, setChatError] = useState('')
  const chatEndRef = useRef(null)

  useEffect(() => {
    getLLMStatus().then(setStatus).catch(() => setStatus(null))
  }, [])

  // A new solve is a new problem instance: do not keep chat history from a
  // previous solution.
  useEffect(() => {
    setMessages([])
    setChatInput('')
    setChatError('')
  }, [result])

  useEffect(() => {
    chatEndRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages, chatLoading])

  const sendChat = async () => {
    const text = chatInput.trim()
    if (!text || !result || chatLoading) return

    const next = [...messages, { role: 'user', content: text }]
    setMessages(next)
    setChatInput('')
    setChatLoading(true)
    setChatError('')

    try {
      const data = await chatWithExplainer(
        { problem_type: problemType, solution: result, messages: next },
        { timeout: 60000 },
      )
      setMessages([...next, { role: 'assistant', content: data.reply || 'No response was returned.' }])
    } catch (err) {
      const message = errorMessage(err)
      setChatError(message)
      setMessages([...next, { role: 'assistant', content: message }])
    } finally {
      setChatLoading(false)
    }
  }

  const report = verifiedExplanation?.business_report

  return (
    <div>
      <div className="section-divider">Business explanation (from the actual result)</div>
      <BusinessReport report={report} problemType={problemType} onOpenSteps={onOpenSteps} />

      {!report && verifiedExplanation && (
        <div className="card" style={{ marginBottom: '1rem' }}>
          <div className="card-title">Summary</div>
          <p style={{ margin: 0, lineHeight: 1.7 }}>{verifiedExplanation.summary}</p>
        </div>
      )}

      <div className="section-divider">AI chatbot (grounded on the verified solver trace)</div>
      {status && (
        <div className={`alert ${status.enabled ? 'alert-info' : 'alert-warning'}`} style={{ marginBottom: '1rem' }}>
          <span className="alert-icon">{status.enabled ? 'AI' : 'i'}</span>
          <span>
            {status.enabled
              ? `AI chatbot enabled (${status.provider} · ${status.model}). Ask questions about this solved problem; answers are checked against the solver result.`
              : 'The AI chatbot is not configured. The business report above is fully available without it. Set LLM_API_KEY (or run Ollama) to enable the chatbot.'}
          </span>
        </div>
      )}

      {chatError && (
        <div className="alert alert-warning" style={{ marginBottom: '1rem' }}>
          <span className="alert-icon">!</span>
          <span>{chatError}</span>
        </div>
      )}

      <div className="card">
        <div className="card-title">Ask about this solution</div>
        {!result ? (
          <p className="text-muted" style={{ margin: 0 }}>
            Solve a problem first, then ask follow-up questions grounded on its verified result.
          </p>
        ) : (
          <>
            <div style={{ maxHeight: 360, overflowY: 'auto', border: '1px solid var(--border, #e5e7eb)', borderRadius: 8, padding: '0.75rem', marginBottom: '0.75rem' }}>
              {messages.length === 0 && (
                <p className="text-muted" style={{ margin: 0 }}>
                  Ask things like: “Why is this solution optimal?”, “Why was this {problemType === 'Assignment' ? 'assignment' : 'route'} chosen?”,
                  “What does the total cost mean?”, or “What would happen if demand increased?”
                </p>
              )}
              {messages.map((m, i) => (
                <div key={i} style={{ display: 'flex', justifyContent: m.role === 'user' ? 'flex-end' : 'flex-start', marginBottom: '0.5rem' }}>
                  <div style={{ maxWidth: '85%', padding: '0.5rem 0.75rem', borderRadius: 10, background: m.role === 'user' ? '#4f46e5' : 'var(--surface-2, #f3f4f6)', color: m.role === 'user' ? '#fff' : 'inherit', whiteSpace: 'pre-wrap' }}>
                    {m.content}
                  </div>
                </div>
              ))}
              {chatLoading && <p className="text-muted" style={{ margin: 0 }}>Thinking…</p>}
              <div ref={chatEndRef} />
            </div>
            <div style={{ display: 'flex', gap: '0.5rem' }}>
              <input
                className="form-control"
                value={chatInput}
                placeholder="Ask a question about this solution..."
                onChange={(e) => setChatInput(e.target.value)}
                onKeyDown={(e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendChat() } }}
                disabled={chatLoading || status?.enabled === false}
              />
              <button className="btn btn-primary" onClick={sendChat} disabled={chatLoading || !chatInput.trim() || status?.enabled === false}>
                Send
              </button>
            </div>
          </>
        )}
      </div>
    </div>
  )
}

export default AITab
