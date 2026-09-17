import { useEffect, useState } from 'react'
import './requests.css'

const requestsEndpoint = 'http://localhost/requests.php'
const actionEndpoint = 'http://localhost/acceptreject.php'

function RequestTable({ requests, emptyMessage, type, onRequestAction, updatingRequestId }) {
  if (requests.length === 0) {
    return <p className="requests-empty">{emptyMessage}</p>
  }

  return (
    <div className="requests-table-wrap">
      <table className="requests-table">
        <thead>
          <tr>
            <th>Request ID</th>
            {type === 'sent' ? (
              <>
                <th>Donor ID</th>
                <th>Donor name</th>
              </>
            ) : (
              <>
                <th>Requester ID</th>
                <th>Requester name</th>
              </>
            )}
            <th>Request date</th>
            {type === 'sent' && <th>Phone</th>}
            <th>Status</th>
            {type === 'received' && <th>Action</th>}
          </tr>
        </thead>
        <tbody>
          {requests.map((request) => (
            <tr key={request.request_id}>
              <td>{request.request_id}</td>
              <td>{type === 'sent' ? request.donor_id : request.requester_id}</td>
              <td>{type === 'sent' ? request.donor_name : request.requester_name}</td>
              <td>{request.request_date || '—'}</td>
              {type === 'sent' && <td>{request.donor_phone || '—'}</td>}
              <td>
                <span className={`request-status ${String(request.status || '').toLowerCase()}`}>
                  {request.status || 'Unknown'}
                </span>
              </td>
              {type === 'received' && (
                <td className="request-actions">
                  <button
                    className="request-action accept"
                    type="button"
                    onClick={() => onRequestAction(request.request_id, 'Accepted')}
                    disabled={updatingRequestId === request.request_id}
                  >
                    Accept
                  </button>
                  <button
                    className="request-action reject"
                    type="button"
                    onClick={() => onRequestAction(request.request_id, 'Rejected')}
                    disabled={updatingRequestId === request.request_id}
                  >
                    Reject
                  </button>
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

function Requests() {
  const [sentRequests, setSentRequests] = useState([])
  const [receivedRequests, setReceivedRequests] = useState([])
  const [message, setMessage] = useState('Loading requests...')
  const [updatingRequestId, setUpdatingRequestId] = useState(null)

  const handleRequestAction = async (requestId, status) => {
    setUpdatingRequestId(requestId)

    try {
      const response = await fetch(actionEndpoint, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: requestId, status }),
      })
      const result = await response.json()

      if (!response.ok) {
        throw new Error(result.message || 'Unable to update request.')
      }

      setReceivedRequests((requests) => requests.map((request) => (
        request.request_id === requestId ? { ...request, status } : request
      )))
    } catch (error) {
      console.error('Update request error', error)
      setMessage(error.message || 'Unable to update request.')
    } finally {
      setUpdatingRequestId(null)
    }
  }

  useEffect(() => {
    const loadRequests = async () => {
      try {
        const response = await fetch(requestsEndpoint, { credentials: 'include' })
        const result = await response.json()

        if (!response.ok) {
          throw new Error(result.message || 'Unable to load requests.')
        }

        setSentRequests(Array.isArray(result.sent) ? result.sent : [])
        setReceivedRequests(Array.isArray(result.received) ? result.received : [])
        setMessage('')
      } catch (error) {
        console.error('Load requests error', error)
        setMessage(error.message || 'Unable to load requests.')
      }
    }

    loadRequests()
  }, [])

  return (
    <main className="requests-container">
      <div className="requests-heading">
        <p className="requests-eyebrow">Request management</p>
        <h1>My Requests</h1>
      </div>

      {message ? (
        <p className="requests-message">{message}</p>
      ) : (
        <div className="requests-sections">
          <section className="requests-section" aria-labelledby="received-requests-title">
            <h2 id="received-requests-title">Received Requests</h2>
            <RequestTable
              requests={receivedRequests}
              emptyMessage="You have not received any requests."
              type="received"
              onRequestAction={handleRequestAction}
              updatingRequestId={updatingRequestId}
            />
          </section>
            <section className="requests-section" aria-labelledby="sent-requests-title">
            <h2 id="sent-requests-title">Sent Requests</h2>
            <RequestTable requests={sentRequests} emptyMessage="You have not sent any requests." type="sent" />
          </section>
        </div>
      )}
    </main>
  )
}

export default Requests;