import { useState } from 'react'
import { projectAPI } from '../services/api'

export default function EditProjectModal({ project, onClose, onProjectUpdated }) {
    const [name, setName] = useState(project.name)
    const [description, setDescription] = useState(project.description || '')
    const [error, setError] = useState('')
    const [loading, setLoading] = useState(false)

    const handleSubmit = async (e) => {
        e.preventDefault()
        setError('')
        setLoading(true)

        try {
            const response = await projectAPI.update(project.id, { name, description })
            onProjectUpdated(response.data.project)
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to update project')
            setLoading(false)
        }
    }

    const handleDelete = async () => {
        if (!confirm('Are you sure you want to delete this project? All tasks will be deleted.')) {
            return
        }

        setLoading(true)
        try {
            await projectAPI.delete(project.id)
            onProjectUpdated(null) // Signal deletion
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete project')
            setLoading(false)
        }
    }

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal" onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h3>Edit Project</h3>
                    <button className="close-modal" onClick={onClose}>&times;</button>
                </div>
                <div className="modal-body">
                    <form onSubmit={handleSubmit}>
                        {error && (
                            <div className="alert alert-error">{error}</div>
                        )}

                        <div className="form-group">
                            <label htmlFor="project-name">Project Name *</label>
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
                            <label htmlFor="project-description">Description</label>
                            <textarea
                                id="project-description"
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                rows="3"
                                placeholder="What is this project about?"
                            ></textarea>
                        </div>

                        <div style={{ display: 'flex', gap: '1rem' }}>
                            <button type="submit" className="btn btn-primary" disabled={loading} style={{ flex: 1 }}>
                                {loading ? 'Saving...' : 'Save Changes'}
                            </button>
                            <button
                                type="button"
                                className="btn btn-danger"
                                onClick={handleDelete}
                                disabled={loading}
                            >
                                Delete
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    )
}
