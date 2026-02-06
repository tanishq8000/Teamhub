import { useState, useEffect } from 'react'
import { taskAPI, teamAPI } from '../services/api'

export default function CreateTaskModal({ projectId, teamId, onClose, onTaskCreated }) {
    const [title, setTitle] = useState('')
    const [description, setDescription] = useState('')
    const [status, setStatus] = useState('todo')
    const [assignedTo, setAssignedTo] = useState('')
    const [dueDate, setDueDate] = useState('')
    const [teamMembers, setTeamMembers] = useState([])
    const [error, setError] = useState('')
    const [loading, setLoading] = useState(false)

    useEffect(() => {
        loadTeamMembers()
    }, [teamId])

    const loadTeamMembers = async () => {
        try {
            const response = await teamAPI.getMembers(teamId)
            setTeamMembers(response.data.members || [])
        } catch (err) {
            console.error('Failed to load team members:', err)
        }
    }

    const handleSubmit = async (e) => {
        e.preventDefault()
        setError('')
        setLoading(true)

        try {
            const taskData = {
                title,
                description,
                status,
                due_date: dueDate || null
            }

            if (assignedTo) {
                taskData.assigned_to = parseInt(assignedTo)
            }

            const response = await taskAPI.create(projectId, taskData)
            onTaskCreated(response.data.task)
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to create task')
        } finally {
            setLoading(false)
        }
    }

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal" onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h3>Create New Task</h3>
                    <button className="close-modal" onClick={onClose}>&times;</button>
                </div>
                <div className="modal-body">
                    <form onSubmit={handleSubmit}>
                        {error && (
                            <div className="alert alert-error">{error}</div>
                        )}

                        <div className="form-group">
                            <label htmlFor="task-title">Task Title *</label>
                            <input
                                type="text"
                                id="task-title"
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                required
                                placeholder="Enter task title"
                            />
                        </div>

                        <div className="form-group">
                            <label htmlFor="task-description">Description</label>
                            <textarea
                                id="task-description"
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                rows="3"
                                placeholder="What needs to be done?"
                            ></textarea>
                        </div>

                        <div className="form-group">
                            <label htmlFor="task-status">Status</label>
                            <select
                                id="task-status"
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                            >
                                <option value="todo">To Do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="done">Done</option>
                            </select>
                        </div>

                        <div className="form-group">
                            <label htmlFor="task-assigned">Assign To</label>
                            <select
                                id="task-assigned"
                                value={assignedTo}
                                onChange={(e) => setAssignedTo(e.target.value)}
                            >
                                <option value="">Unassigned</option>
                                {teamMembers.map(member => (
                                    <option key={member.user_id} value={member.user_id}>
                                        {member.user_name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="form-group">
                            <label htmlFor="task-due-date">Due Date</label>
                            <input
                                type="date"
                                id="task-due-date"
                                value={dueDate}
                                onChange={(e) => setDueDate(e.target.value)}
                            />
                        </div>

                        <button type="submit" className="btn btn-primary" disabled={loading}>
                            {loading ? 'Creating...' : 'Create Task'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    )
}
