import { useState, useEffect } from 'react'
import { useParams, Link, useNavigate } from 'react-router-dom'
import { projectAPI, taskAPI } from '../services/api'
import CreateTaskModal from '../components/CreateTaskModal'
import EditTaskModal from '../components/EditTaskModal'

export default function ProjectDetails() {
    const { projectId } = useParams()
    const navigate = useNavigate()
    const [project, setProject] = useState(null)
    const [tasks, setTasks] = useState([])
    const [loading, setLoading] = useState(true)
    const [showCreateTask, setShowCreateTask] = useState(false)
    const [editingTask, setEditingTask] = useState(null)

    useEffect(() => {
        loadProject()
        loadTasks()
    }, [projectId])

    const loadProject = async () => {
        try {
            const response = await projectAPI.get(projectId)
            setProject(response.data.project)
            setLoading(false)
        } catch (error) {
            console.error('Failed to load project:', error)
            setLoading(false)
        }
    }

    const loadTasks = async () => {
        try {
            const response = await taskAPI.getProjectTasks(projectId)
            setTasks(response.data.tasks)
        } catch (error) {
            console.error('Failed to load tasks:', error)
        }
    }

    const groupTasksByStatus = () => {
        return {
            todo: tasks.filter(t => t.status === 'todo'),
            in_progress: tasks.filter(t => t.status === 'in_progress'),
            done: tasks.filter(t => t.status === 'done'),
        }
    }

    const handleTaskCreated = (newTask) => {
        setTasks([...tasks, newTask])
        setShowCreateTask(false)
    }

    const handleTaskClick = (task) => {
        setEditingTask(task)
    }

    const handleTaskUpdated = (updatedTask) => {
        if (updatedTask === null) {
            // Task was deleted
            setTasks(tasks.filter(t => t.id !== editingTask.id))
        } else {
            // Task was updated
            setTasks(tasks.map(t => t.id === updatedTask.id ? updatedTask : t))
        }
        setEditingTask(null)
    }

    if (loading) {
        return (
            <div className="loading-container">
                <div className="spinner"></div>
            </div>
        )
    }

    const taskGroups = groupTasksByStatus()

    return (
        <div>
            <nav className="navbar">
                <div className="nav-content">
                    <Link to="/dashboard" style={{ textDecoration: 'none' }}>
                        <h1 className="logo">TeamHub</h1>
                    </Link>
                    <button
                        className="btn btn-outline"
                        onClick={() => navigate('/dashboard')}
                        style={{ marginLeft: 'auto' }}
                    >
                        ← Back to Dashboard
                    </button>
                </div>
            </nav>

            <main className="main-content">
                {project && (
                    <>
                        <div className="team-header">
                            <div>
                                <h2 className="team-title">{project.name}</h2>
                                <p className="team-desc">{project.description || 'No description'}</p>
                            </div>
                            <div className="team-actions">
                                <button
                                    className="btn btn-primary"
                                    onClick={() => setShowCreateTask(true)}
                                >
                                    + New Task
                                </button>
                            </div>
                        </div>

                        <div className="task-columns">
                            <div className="task-column">
                                <div className="column-header">
                                    <span className="column-title">To Do</span>
                                    <span className="task-count">{taskGroups.todo.length}</span>
                                </div>
                                <div className="task-list">
                                    {taskGroups.todo.map(task => (
                                        <div
                                            key={task.id}
                                            className="task-card"
                                            onClick={() => handleTaskClick(task)}
                                        >
                                            <div className="task-title">{task.title}</div>
                                            <div className="task-meta">
                                                <span>{task.assigned_to_name || 'Unassigned'}</span>
                                                {task.due_date && <span>{task.due_date}</span>}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="task-column">
                                <div className="column-header">
                                    <span className="column-title">In Progress</span>
                                    <span className="task-count">{taskGroups.in_progress.length}</span>
                                </div>
                                <div className="task-list">
                                    {taskGroups.in_progress.map(task => (
                                        <div
                                            key={task.id}
                                            className="task-card"
                                            onClick={() => handleTaskClick(task)}
                                        >
                                            <div className="task-title">{task.title}</div>
                                            <div className="task-meta">
                                                <span>{task.assigned_to_name || 'Unassigned'}</span>
                                                {task.due_date && <span>{task.due_date}</span>}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="task-column">
                                <div className="column-header">
                                    <span className="column-title">Done</span>
                                    <span className="task-count">{taskGroups.done.length}</span>
                                </div>
                                <div className="task-list">
                                    {taskGroups.done.map(task => (
                                        <div
                                            key={task.id}
                                            className="task-card"
                                            onClick={() => handleTaskClick(task)}
                                        >
                                            <div className="task-title">{task.title}</div>
                                            <div className="task-meta">
                                                <span>{task.assigned_to_name || 'Unassigned'}</span>
                                                {task.due_date && <span>{task.due_date}</span>}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </>
                )}
            </main>

            {showCreateTask && project && (
                <CreateTaskModal
                    projectId={projectId}
                    teamId={project.team_id}
                    onClose={() => setShowCreateTask(false)}
                    onTaskCreated={handleTaskCreated}
                />
            )}

            {editingTask && project && (
                <EditTaskModal
                    task={editingTask}
                    teamId={project.team_id}
                    onClose={() => setEditingTask(null)}
                    onTaskUpdated={handleTaskUpdated}
                />
            )}
        </div>
    )
}
