import { useState } from 'react'
import { projectAPI } from '../services/api'

export default function CreateProjectModal({ teamId, onClose, onProjectCreated }) {
    const [name, setName] = useState('')
    const [description, setDescription] = useState('')
    const [error, setError] = useState('')
    const [loading, setLoading] = useState(false)

    const handleSubmit = async (e) => {
        e.preventDefault()
        setError('')
        setLoading(true)

        try {
            const response = await projectAPI.create(teamId, { name, description })
            onProjectCreated(response.data.project)
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to create project')
        } finally {
            setLoading(false)
        }
    }

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal" onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h3>Create New Project</h3>
                    <button className="close-modal" onClick={onClose}>&times;</button>
                </div>
                <div className="modal-body">
                    <form onSubmit={handleSubmit}>
                        {error && (
                            <div className="alert alert-error">{error}</div>
                        )}

                        <div className="form-group">
                            <label htmlFor="project-name">Project Name</label>
                            <input
                                type="text"
                                id="project-name"
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                required
                                placeholder="Enter project name"
                            />
                        </div>

                        <div className="form-group">
                            <label htmlFor="project-description">Description (Optional)</label>
                            <textarea
                                id="project-description"
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                rows="3"
                                placeholder="What is this project about?"
                            ></textarea>
                        </div>

                        <button type="submit" className="btn btn-primary" disabled={loading}>
                            {loading ? 'Creating...' : 'Create Project'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    )
}
