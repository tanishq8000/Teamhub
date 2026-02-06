import axios from 'axios'

const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8080/api'

// Create axios instance
const api = axios.create({
    baseURL: API_BASE_URL,
    headers: {
        'Content-Type': 'application/json',
    },
})

// Request interceptor to add auth token
api.interceptors.request.use(
    (config) => {
        const token = localStorage.getItem('token')
        if (token) {
            config.headers.Authorization = `Bearer ${token}`
        }
        return config
    },
    (error) => Promise.reject(error)
)

// Response interceptor for error handling
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            // Unauthorized - clear token and redirect to login
            localStorage.removeItem('token')
            localStorage.removeItem('user')
            window.location.href = '/login'
        }
        return Promise.reject(error)
    }
)

// Auth API
export const authAPI = {
    signup: (data) => api.post('/auth/signup', data),
    login: (data) => api.post('/auth/login', data),
    me: () => api.get('/auth/me'),
}

// Team API
export const teamAPI = {
    getAll: () => api.get('/teams'),
    create: (data) => api.post('/teams', data),
    get: (id) => api.get(`/teams/${id}`),
    getMembers: (id) => api.get(`/teams/${id}/members`),
    invite: (id, email) => api.post(`/teams/${id}/invite`, { email }),
}

// Project API
export const projectAPI = {
    getTeamProjects: (teamId) => api.get(`/teams/${teamId}/projects`),
    create: (teamId, data) => api.post(`/teams/${teamId}/projects`, data),
    get: (id) => api.get(`/projects/${id}`),
    update: (id, data) => api.put(`/projects/${id}`, data),
    delete: (id) => api.delete(`/projects/${id}`),
}

// Task API
export const taskAPI = {
    getProjectTasks: (projectId, filters = {}) => {
        const params = new URLSearchParams(filters).toString()
        return api.get(`/projects/${projectId}/tasks${params ? `?${params}` : ''}`)
    },
    create: (projectId, data) => api.post(`/projects/${projectId}/tasks`, data),
    get: (id) => api.get(`/tasks/${id}`),
    update: (id, data) => api.put(`/tasks/${id}`, data),
    delete: (id) => api.delete(`/tasks/${id}`),
}

export default api
