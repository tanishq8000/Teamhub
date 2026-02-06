import { useState } from 'react'
import { teamAPI } from '../services/api'

export default function CreateTeamModal({ onClose, onTeamCreated }) {
    const [name, setName] = useState('')
    const [description, setDescription] = useState('')
    const [error, setError] = useState('')
    const [loading, setLoading] = useState(false)

    const handleSubmit = async (e) => {
        e.preventDefault()
        setError('')
        setLoading(true)

        console.log('Creating team with name:', name)

        try {
            const response = await teamAPI.create({ name, description })
            console.log('Team created successfully:', response.data)
            onTeamCreated(response.data.team)
        } catch (err) {
            console.error('Team creation error:', err)
            const errorMessage = err.response?.data?.message || err.message || 'Failed to create team'
            setError(errorMessage)
            setLoading(false)
        }
    }

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal" onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h3>Create New Team</h3>
                    <button className="close-modal" onClick={onClose}>&times;</button>
                </div>
                <div className="modal-body">
                    <form onSubmit={handleSubmit}>
                        {error && (
                            <div className="alert alert-error">{error}</div>
                        )}

                        <div className="form-group">
                            <label htmlFor="team-name">Team Name</label>
                            <input
                                type="text"
                                id="team-name"
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                required
                                placeholder="Enter team name"
                            />
                        </div>

                        <div className="form-group">
                            <label htmlFor="team-description">Description (Optional)</label>
                            <textarea
                                id="team-description"
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                rows="3"
                                placeholder="What is this team about?"
                            ></textarea>
                        </div>

                        <button type="submit" className="btn btn-primary" disabled={loading}>
                            {loading ? 'Creating...' : 'Create Team'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    )
}
