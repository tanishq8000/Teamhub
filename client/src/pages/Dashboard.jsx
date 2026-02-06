import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../contexts/AuthContext'
import { teamAPI, projectAPI } from '../services/api'
import CreateTeamModal from '../components/CreateTeamModal'
import CreateProjectModal from '../components/CreateProjectModal'
import InviteMemberModal from '../components/InviteMemberModal'
import EditProjectModal from '../components/EditProjectModal'

export default function Dashboard() {
    const { user, logout } = useAuth()
    const [teams, setTeams] = useState([])
    const [selectedTeam, setSelectedTeam] = useState(null)
    const [projects, setProjects] = useState([])
    const [loading, setLoading] = useState(true)
    const [showCreateTeam, setShowCreateTeam] = useState(false)
    const [showCreateProject, setShowCreateProject] = useState(false)
    const [showInviteMember, setShowInviteMember] = useState(false)
    const [editingProject, setEditingProject] = useState(null)

    useEffect(() => {
        loadTeams()
    }, [])

    useEffect(() => {
        if (selectedTeam) {
            loadProjects()
        }
    }, [selectedTeam])

    const loadTeams = async () => {
        try {
            const response = await teamAPI.getAll()
            setTeams(response.data.teams)
            if (response.data.teams.length > 0 && !selectedTeam) {
                setSelectedTeam(response.data.teams[0])
            }
            setLoading(false)
        } catch (error) {
            console.error('Failed to load teams:', error)
            setLoading(false)
        }
    }

    const loadProjects = async () => {
        if (!selectedTeam) return

        try {
            const response = await projectAPI.getTeamProjects(selectedTeam.id)
            setProjects(response.data.projects)
        } catch (error) {
            console.error('Failed to load projects:', error)
        }
    }

    const handleTeamChange = (e) => {
        const teamId = parseInt(e.target.value)
        const team = teams.find(t => t.id === teamId)
        setSelectedTeam(team)
    }

    const handleTeamCreated = (newTeam) => {
        setTeams([...teams, newTeam])
        setSelectedTeam(newTeam)
        setShowCreateTeam(false)
    }

    const handleProjectCreated = (newProject) => {
        setProjects([...projects, newProject])
        setShowCreateProject(false)
    }

    const handleProjectUpdated = (updatedProject) => {
        if (updatedProject === null) {
            // Project was deleted
            setProjects(projects.filter(p => p.id !== editingProject.id))
        } else {
            // Project was updated
            setProjects(projects.map(p => p.id === updatedProject.id ? updatedProject : p))
        }
        setEditingProject(null)
    }

    if (loading) {
        return (
            <div className="loading-container">
                <div className="spinner"></div>
            </div>
        )
    }

    return (
        <>
            <nav className="navbar">
                <div className="nav-content">
                    <Link to="/dashboard" style={{ textDecoration: 'none' }}>
                        <h1 className="logo">TeamHub</h1>
                    </Link>
                    <div className="nav-actions">
                        {teams.length > 0 && (
                            <select
                                className="team-select"
                                value={selectedTeam?.id || ''}
                                onChange={handleTeamChange}
                            >
                                <option value="">Select Team</option>
                                {teams.map(team => (
                                    <option key={team.id} value={team.id}>
                                        {team.name}
                                    </option>
                                ))}
                            </select>
                        )}
                        <button
                            className="btn btn-secondary"
                            onClick={() => setShowCreateTeam(true)}
                        >
                            + New Team
                        </button>
                        <button className="btn btn-outline" onClick={logout}>
                            Logout
                        </button>
                    </div>
                </div>
            </nav>

            <main className="main-content">
                {selectedTeam ? (
                    <>
                        <div className="team-header">
                            <div>
                                <h2 className="team-title">{selectedTeam.name}</h2>
                                {selectedTeam.description && (
                                    <p className="team-desc">{selectedTeam.description}</p>
                                )}
                            </div>
                            <div className="team-actions">
                                <button
                                    className="btn btn-secondary"
                                    onClick={() => setShowInviteMember(true)}
                                >
                                    Invite Member
                                </button>
                                <button
                                    className="btn btn-primary"
                                    onClick={() => setShowCreateProject(true)}
                                >
                                    + New Project
                                </button>
                            </div>
                        </div>

                        {projects.length > 0 ? (
                            <div className="projects-grid">
                                {projects.map(project => (
                                    <div key={project.id} style={{ position: 'relative' }}>
                                        <Link
                                            to={`/projects/${project.id}`}
                                            style={{ textDecoration: 'none' }}
                                        >
                                            <div className="project-card">
                                                <h3>{project.name}</h3>
                                                <p>{project.description || 'No description'}</p>
                                                <div className="project-stats">
                                                    <div className="stat">
                                                        <span className="stat-number">{project.total_tasks || 0}</span>
                                                        <span>tasks</span>
                                                    </div>
                                                    <div className="stat">
                                                        <span className="stat-number">{project.completed_tasks || 0}</span>
                                                        <span>completed</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </Link>
                                        <button
                                            className="project-edit-btn"
                                            onClick={(e) => {
                                                e.preventDefault()
                                                setEditingProject(project)
                                            }}
                                            title="Edit project"
                                        >
                                            Edit
                                        </button>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="empty-state">
                                <svg className="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path d="M12 4v16m8-8H4" strokeWidth="2" strokeLinecap="round" />
                                </svg>
                                <h3>No Projects Yet</h3>
                                <p>Create your first project to start managing tasks</p>
                            </div>
                        )}
                    </>
                ) : (
                    <div className="empty-state">
                        <svg className="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M12 4v16m8-8H4" strokeWidth="2" strokeLinecap="round" />
                        </svg>
                        <h3>Get Started</h3>
                        <p>Create a team to start managing projects</p>
                    </div>
                )}
            </main>

            {showCreateTeam && (
                <CreateTeamModal
                    onClose={() => setShowCreateTeam(false)}
                    onTeamCreated={handleTeamCreated}
                />
            )}

            {showCreateProject && selectedTeam && (
                <CreateProjectModal
                    teamId={selectedTeam.id}
                    onClose={() => setShowCreateProject(false)}
                    onProjectCreated={handleProjectCreated}
                />
            )}

            {showInviteMember && selectedTeam && (
                <InviteMemberModal
                    teamId={selectedTeam.id}
                    onClose={() => setShowInviteMember(false)}
                />
            )}

            {editingProject && (
                <EditProjectModal
                    project={editingProject}
                    onClose={() => setEditingProject(null)}
                    onProjectUpdated={handleProjectUpdated}
                />
            )}
        </>
    )
}
