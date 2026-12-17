import { useEffect, useMemo, useRef, useState } from 'react'
import {
  solveTransportation,
  explainTransportation,
  solveAssignment,
  explainAssignment,
  explainTransportationLLM,
  explainAssignmentLLM,
  chatWithExplainer,
  getLLMStatus,
} from '../api/client.js'

const SAMPLES = {
  transportation: {
    cost_matrix: [[2, 3, 1], [5, 4, 8], [5, 6, 8]],
    supply: [20, 15, 40],
    demand: [20, 10, 45],
    method: "Vogel's Approximation Method",
    optimize: true,
    source_names: ['S1', 'S2', 'S3'],
    dest_names: ['D1', 'D2', 'D3'],
  },
  assignment: {
    cost_matrix: [[9, 2, 7], [6, 4, 3], [5, 8, 1]],
    problem_type: 'Minimization',
    row_names: ['W1', 'W2', 'W3'],
    col_names: ['J1', 'J2', 'J3'],
  },
}

function ExplanationColumn({ title, icon, explanation, accent }) {
  if (!explanation) {
    return (
      <div className="card" style={{ minHeight: 160 }}>
        <div className="card-title">{icon} {title}</div>
        <p className="text-muted" style={{ margin: 0 }}>
          Solve a problem to see this explanation.
        </p>
      </div>
    )
  }
  return (
    <div className="card" style={{ minHeight: 160, borderTop: `3px solid ${accent}` }}>
      <div className="card-title">{icon} {title}</div>
      <p style={{ marginTop: 0 }}>{explanation.summary}</p>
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
          <p style={{ margin: '0.25rem 0 0' }}>{explanation.optimality_reason}</p>
        </>
      )}
      <div style={{ marginTop: '0.75rem', display: 'flex', gap: '0.5rem', flexWrap: 'wrap' }}>
        <span className={`badge ${explanation.engine === 'llm' ? 'badge-green' : 'badge-orange'}`}>
          {explanation.engine === 'llm' ? 'LLM-generated' : 'Rule-based fallback'}
        </span>
        {explanation.grounding && (
          <span
            className={`badge ${explanation.grounding.passed ? 'badge-green' : 'badge-orange'}`}
            title={
              explanation.grounding.passed
                ? 'All numbers in the generated text were found in the solver trace.'
                : `Numbers not found in trace: ${explanation.grounding.ungrounded_numbers.join(', ')}`
            }
          >
            {explanation.grounding.passed ? '✓ Grounded' : '⚠ Check grounding'}
          </span>
        )}
      </div>
    </div>
  )
}

function ExplanationStudio() {
  const [problemType, setProblemType] = useState('transportation')
  const [payloadText, setPayloadText] = useState(
    JSON.stringify(SAMPLES.transportation, null, 2),
  )
  const [result, setResult] = useState(null)
  const [ruleExplanation, setRuleExplanation] = useState(null)
  const [llmExplanation, setLlmExplanation] = useState(null)
  const [status, setStatus] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  const [messages, setMessages] = useState([])
  const [chatInput, setChatInput] = useState('')
  const [chatLoading, setChatLoading] = useState(false)
  const chatEndRef = useRef(null)

  useEffect(() => {
    getLLMStatus().then(setStatus).catch(() => setStatus(null))
  }, [])

  useEffect(() => {
    chatEndRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages, chatLoading])

  const isTransportation = problemType === 'transportation'
  const payload = useMemo(() => {
    try {
      return JSON.parse(payloadText)
    } catch {
      return null
    }
  }, [payloadText])

  const switchType = (type) => {
    setProblemType(type)
    setPayloadText(JSON.stringify(SAMPLES[type], null, 2))
    setResult(null)
    setRuleExplanation(null)
    setLlmExplanation(null)
    setMessages([])
    setError('')
  }

  const handleCompare = async () => {
    setError('')
    if (!payload) {
      setError('The request body is not valid JSON.')
      return
    }
    setLoading(true)
    setResult(null)
    setRuleExplanation(null)
    setLlmExplanation(null)
    setMessages([])

    try {
      const solved = isTransportation
        ? await solveTransportation(payload)
        : await solveAssignment(payload)
      setResult(solved)

      // Rule-based (verified) explanation
      try {
        const rule = isTransportation
          ? await explainTransportation(payload)
          : await explainAssignment(payload)
        setRuleExplanation(rule)
      } catch { /* rule explanation is optional */ }

      // LLM-backed explanation (falls back to rule-based when unconfigured)
      try {
        const ai = isTransportation
          ? await explainTransportationLLM(payload)
          : await explainAssignmentLLM(payload)
        setLlmExplanation(ai)
      } catch (e) {
        const detail = e.response?.data?.detail
        setError(
          typeof detail === 'string'
            ? detail
            : 'AI explanation failed. The verified explanation is still available.',
        )
      }
    } catch (err) {
      const detail = err.response?.data?.detail
      let msg
      if (Array.isArray(detail?.errors)) msg = detail.errors.join('; ')
      else if (typeof detail === 'string') msg = detail
      else if (detail?.message) msg = detail.message
      else if (!err.response) msg = 'Cannot reach the backend. Is FastAPI running on port 8000?'
      else msg = `Solve failed (HTTP ${err.response?.status ?? 'unknown'}).`
      setError(msg)
    } finally {
      setLoading(false)
    }
  }

  const sendChat = async () => {
    const text = chatInput.trim()
    if (!text || !result || chatLoading) return
    const next = [...messages, { role: 'user', content: text }]
    setMessages(next)
    setChatInput('')
    setChatLoading(true)
    try {
      const data = await chatWithExplainer({
        problem_type: isTransportation ? 'Transportation' : 'Assignment',
        solution: result,
        messages: next,
      })
      setMessages([...next, { role: 'assistant', content: data.reply }])
    } catch (err) {
      const detail = err.response?.data?.detail
      setMessages([
        ...next,
        {
          role: 'assistant',
          content:
            typeof detail === 'string'
              ? detail
              : 'The AI explainer could not be reached.',
        },
      ])
    } finally {
      setChatLoading(false)
    }
  }

  return (
    <div>
      <div className="page-header">
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', marginBottom: '0.35rem' }}>
          <span style={{ fontSize: '1.75rem' }}>🤖</span>
          <h1 className="page-title">
            <span className="page-title-gradient">AI</span> Explanation Studio
          </h1>
        </div>
        <p className="page-subtitle">
          Rule-based verified explanations side by side with an LLM explainer and an interactive session.
        </p>
      </div>

      {status && (
        <div className={`alert ${status.enabled ? 'alert-info' : 'alert-warning'}`} style={{ marginBottom: '1rem' }}>
          <span className="alert-icon">{status.enabled ? '🤖' : 'ℹ️'}</span>
          <span>
            {status.enabled
              ? `LLM enabled (${status.provider} · ${status.model}). The AI column is generated from the verified solver trace.`
              : 'LLM is not configured, so the AI column currently falls back to the rule-based engine. Set LLM_API_KEY (and optionally LLM_MODEL / LLM_BASE_URL) to enable it.'}
          </span>
        </div>
      )}

      <div className="tabs">
        {[
          { id: 'transportation', label: 'Transportation', icon: '🚚' },
          { id: 'assignment', label: 'Assignment', icon: '📋' },
        ].map((t) => (
          <button
            key={t.id}
            className={`tab-btn ${problemType === t.id ? 'active' : ''}`}
            onClick={() => switchType(t.id)}
          >
            {t.icon} {t.label}
          </button>
        ))}
      </div>

      <div className="tab-content">
        <div className="card">
          <div className="card-title">📝 Request body (JSON)</div>
          <textarea
            className="form-control"
            style={{ minHeight: 220, fontFamily: 'monospace', fontSize: '0.85rem' }}
            value={payloadText}
            onChange={(e) => setPayloadText(e.target.value)}
            spellCheck={false}
          />
          <div style={{ display: 'flex', gap: '0.5rem', marginTop: '0.75rem' }}>
            <button className="btn btn-primary" onClick={handleCompare} disabled={loading}>
              {loading ? 'Solving…' : '⚡ Solve & Compare'}
            </button>
            <button
              className="btn btn-secondary"
              onClick={() => setPayloadText(JSON.stringify(SAMPLES[problemType], null, 2))}
              disabled={loading}
            >
              ↺ Reset sample
            </button>
          </div>
          {error && (
            <div className="alert alert-warning" style={{ marginTop: '0.75rem' }}>
              <span className="alert-icon">⚠️</span>
              <span>{error}</span>
            </div>
          )}
        </div>

        <div className="grid-2" style={{ marginTop: '1rem' }}>
          <ExplanationColumn
            title="Verified (rule-based)"
            icon="🛡️"
            accent="#22c55e"
            explanation={ruleExplanation}
          />
          <ExplanationColumn
            title="AI (LLM)"
            icon="🤖"
            accent="#6366f1"
            explanation={llmExplanation}
          />
        </div>

        <div className="card" style={{ marginTop: '1rem' }}>
          <div className="card-title">💬 Interactive session</div>
          {!result ? (
            <p className="text-muted" style={{ margin: 0 }}>
              Solve a problem first, then ask follow-up questions grounded on its verified trace.
            </p>
          ) : (
            <>
              <div
                style={{
                  maxHeight: 320,
                  overflowY: 'auto',
                  border: '1px solid var(--border, #e5e7eb)',
                  borderRadius: 8,
                  padding: '0.75rem',
                  marginBottom: '0.75rem',
                }}
              >
                {messages.length === 0 && (
                  <p className="text-muted" style={{ margin: 0 }}>
                    Ask things like: “Why was that route chosen?”, “Why is this optimal?”,
                    “What does degeneracy mean here?”, or “What if demand at D3 increased?”
                  </p>
                )}
                {messages.map((m, i) => (
                  <div
                    key={i}
                    style={{
                      display: 'flex',
                      justifyContent: m.role === 'user' ? 'flex-end' : 'flex-start',
                      marginBottom: '0.5rem',
                    }}
                  >
                    <div
                      style={{
                        maxWidth: '85%',
                        padding: '0.5rem 0.75rem',
                        borderRadius: 10,
                        background: m.role === 'user' ? '#4f46e5' : 'var(--surface-2, #f3f4f6)',
                        color: m.role === 'user' ? '#fff' : 'inherit',
                        whiteSpace: 'pre-wrap',
                      }}
                    >
                      {m.content}
                    </div>
                  </div>
                ))}
                {chatLoading && (
                  <p className="text-muted" style={{ margin: 0 }}>Thinking…</p>
                )}
                <div ref={chatEndRef} />
              </div>
              <div style={{ display: 'flex', gap: '0.5rem' }}>
                <input
                  className="form-control"
                  value={chatInput}
                  placeholder="Ask a follow-up question about this solution…"
                  onChange={(e) => setChatInput(e.target.value)}
                  onKeyDown={(e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                      e.preventDefault()
                      sendChat()
                    }
                  }}
                  disabled={chatLoading}
                />
                <button className="btn btn-primary" onClick={sendChat} disabled={chatLoading || !chatInput.trim()}>
                  Send
                </button>
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  )
}

export default ExplanationStudio
