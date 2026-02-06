import { useState } from 'react'
import { teamAPI } from '../services/api'

export default function InviteMemberModal({ teamId, onClose }) {
    const [email, setEmail] = useState('')
    const [error, setError] = useState('')
    const [success, setSuccess] = useState('')
    const [loading, setLoading] = useState(false)

    const handleSubmit = async (e) => {
        e.preventDefault()
        setError('')
        setSuccess('')
        setLoading(true)

        try {
            const response = await teamAPI.invite(teamId, email)
            setSuccess(response.data.message)
            setEmail('')
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to send invitation')
        } finally {
            setLoading(false)
        }
    }

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal" onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h3>Invite Team Member</h3>
                    <button className="close-modal" onClick={onClose}>&times;</button>
                </div>
                <div className="modal-body">
                    <form onSubmit={handleSubmit}>
                        {error && (
                            <div className="alert alert-error">{error}</div>
                        )}
                        {success && (
                            <div className="alert alert-success">{success}</div>
                        )}

                        <div className="form-group">
                            <label htmlFor="member-email">Email Address</label>
                            <input
                                type="email"
                                id="member-email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                required
                                placeholder="colleague@example.com"
                            />
                        </div>

                        <p style={{ fontSize: '0.9rem', color: 'var(--text-light)', marginBottom: '1rem' }}>
                            <strong>Note:</strong> Email invitations are mocked in this demo. If the user exists, they'll be added immediately.
                        </p>

                        <button type="submit" className="btn btn-primary" disabled={loading}>
                            {loading ? 'Sending...' : 'Send Invitation'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    )
}
