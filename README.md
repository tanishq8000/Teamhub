# TeamHub - Collaborative Project Tracker

A modern, full-stack project management application that enables teams to collaborate on projects, manage tasks, and track progress efficiently.

![TeamHub](https://img.shields.io/badge/PHP-8.2-blue) ![React](https://img.shields.io/badge/React-18-61DAFB) ![SQLite](https://img.shields.io/badge/SQLite-3-green) ![License](https://img.shields.io/badge/license-MIT-green)

## ✨ Features

### 🎯 Core Functionality

- **🔐 Authentication** - Secure JWT-based user signup and login
- **👥 Team Management** - Create teams, invite members, manage multiple teams
-  **📁 Project Organization** - Create, edit, and delete projects within teams
- **✅ Task Management** - Full CRUD operations for tasks with assignment and status tracking
- **📊 Kanban Board** - Visual task board with 3 columns (To Do, In Progress, Done)
- **🎨 Modern UI** - Responsive design with smooth animations and premium aesthetics

### 🚀 Technical Features

- RESTful API architecture
- JWT token authentication
- Normalized database schema with proper relationships
- Role-based team access (owner/member)
- Real-time task status updates
- Responsive mobile-first design
- Docker support for easy deployment

## 🏗️ Tech Stack

### Backend
- **PHP 8.2** - Server-side language
- **SQLite** - Embedded database (zero-config)
- **JWT** - Stateless authentication

### Frontend
- **React 18** - UI library with hooks
- **React Router** - Client-side routing
- **Axios** - HTTP client
- **Vite** - Lightning-fast dev server and build tool
- **Modern CSS** - Custom properties and animations

## 📁 Project Structure

```
TeamHub/
├── public/
│   └── index.php              # Backend API (all routes and logic)
├── client/                    # React frontend
│   ├── src/
│   │   ├── components/        # CreateTaskModal, EditTaskModal, etc.
│   │   ├── contexts/          # AuthContext for global state
│   │   ├── pages/             # Login, Signup, Dashboard, ProjectDetails
│   │   ├── services/          # API client (api.js)
│   │   └── index.css          # Global styles
│   └── package.json
├── database/
│   └── teamhub.sqlite         # SQLite database (auto-created)
├── .env                       # Configuration
├── docker-compose.yml         # Docker setup
└── docs/                      # Documentation
    ├── ARCHITECTURE.md        # Architecture decisions
    └── DATABASE.md            # Database schema and ER diagram
```

## 🚀 Quick Start

### Prerequisites

**Option 1: Using XAMPP (Windows)**
- XAMPP with PHP 8.2+
- Node.js 18+

**Option 2: Using Docker**
- Docker & Docker Compose

### Setup with XAMPP (Recommended for Windows)

#### 1. Backend Setup

```powershell
# Navigate to TeamHub directory
cd TeamHub

# Start PHP server
C:\xampp\php\php.exe -S localhost:8080 -t public
```

The SQLite database will be automatically created at `database/teamhub.sqlite` on first run.

#### 2. Frontend Setup

```powershell
# Navigate to client directory
cd client

# Install dependencies (first time only)
npm install

# Start development server
npm run dev
```

#### 3. Access the Application

- **Frontend**: http://localhost:3000
- **Backend API**: http://localhost:8080

### Setup with Docker

```bash
# Start all services
docker-compose up -d

# Access at http://localhost:3000
```

## 📖 Usage Guide

### Getting Started

1. **Sign Up**: Create a new account at http://localhost:3000/signup
2. **Create a Team**: Click "+ New Team" button in the navbar
3. **Create a Project**: Select your team, then click "+ New Project"
4. **Add Tasks**: Click on a project card, then use "+ New Task"
5. **Manage Tasks**: Click any task to edit status, assignee, or details

### Key Features

#### Team Management
- Switch between teams using the dropdown
- Invite members by email
- View team member list

#### Project Management  
- **Create**: Click "+ New Project" button
- **View**: Click any project card to see details
- **Edit**: Hover over project card, click "Edit" button
- **Delete**: In edit modal, click "Delete" button

#### Task Management
- **Create**: Click "+ New Task" in project details
- **Edit**: Click any task card to open edit modal
- **Assign**: Select team member from dropdown
- **Status**: Choose To Do, In Progress, or Done
- **Delete**: Click "Delete" in edit modal

### Navigation
- Click **TeamHub logo** to return to dashboard
- Use **← Back to Dashboard** button on project pages
- Project cards navigate to Kanban board
- Task cards open edit modal

## 🔌 API Endpoints

### Authentication

```http
POST /api/auth/signup
POST /api/auth/login
GET  /api/auth/me
```

### Teams

```http
GET    /api/teams              # List user's teams
POST   /api/teams              # Create team
GET    /api/teams/{id}/members # List team members
POST   /api/teams/{id}/invite  # Invite member
```

### Projects

```http
GET    /api/teams/{id}/projects    # List team projects
POST   /api/teams/{id}/projects    # Create project
GET    /api/projects/{id}           # Get project details
PUT    /api/projects/{id}           # Update project
DELETE /api/projects/{id}           # Delete project
```

### Tasks

```http
GET    /api/projects/{id}/tasks # List project tasks
POST   /api/projects/{id}/tasks # Create task
PUT    /api/tasks/{id}          # Update task
DELETE /api/tasks/{id}          # Delete task
```

**Authentication**: Include `Authorization: Bearer {token}` header for protected endpoints.

For detailed API documentation with examples, see [docs/API.md](docs/API.md).

## 🗄️ Database Schema

TeamHub uses a **normalized SQLite database** with the following tables:

- **users** - User accounts and authentication
- **teams** - Team information
- **team_members** - User-team relationships (many-to-many)
- **projects** - Projects within teams
- **tasks** - Tasks within projects

**Key Relationships**:
- Users ↔ Teams (many-to-many via team_members)
- Teams → Projects (one-to-many)
- Projects → Tasks (one-to-many)
- Users → Tasks (one-to-many, as creator or assignee)

For complete schema details and ER diagram, see [docs/DATABASE.md](docs/DATABASE.md).

## 🏛️ Architecture

### Design Decisions

**Why SQLite?**
- Zero configuration required
- Single file database (easy backup/restore)
- Perfect for development and small deployments
- No separate database server needed
- Resolves MySQL port conflicts

**Why Plain PHP?**
- Rapid development and prototyping
- Simple deployment (single file)
- All backend logic in one place for easy review
- No framework overhead

**Trade-offs & Future Improvements**:
- Would benefit from framework structure (CodeIgniter) for larger scale
- Consider MySQL for production with high concurrency
- Service layer and OOP refactoring for better testability

For detailed architectural decisions, see [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## 🧪 Testing

```bash
# Test backend endpoints with curl
curl -X POST http://localhost:8080/api/auth/signup \
     -H "Content-Type: application/json" \
     -d '{"name":"Test User","email":"test@example.com","password":"password"}'

# Or use Postman collection (docs/postman_collection.json)
```

## 🔒 Security

- **Password Hashing**: bcrypt with PHP's `password_hash()`
- **JWT Tokens**: Secure, stateless authentication
- **SQL Injection Prevention**: Prepared statements throughout
- **CORS Configuration**: Controlled origins and headers
- **Input Validation**: Server-side validation on all endpoints

## 🎨 UI/UX Highlights

- **Modern Design**: Gradient backgrounds, smooth transitions
- **Hover Effects**: Interactive feedback on all clickable elements
- **Modal Dialogs**: Clean, focused UI for data entry
- **Responsive**: Works on desktop, tablet, and mobile
- **Visual Feedback**: Loading states, success messages, error handling

## 📦 Deployment

### Production Checklist

1. **Environment Configuration**
   ```env
   CI_ENVIRONMENT=production
   jwt.secret=<strong-random-secret>
   cors.allowedOrigins=https://yourdomain.com
   ```

2. **Build Frontend**
   ```bash
   cd client
   npm run build
   ```

3. **Database** (For MySQL migration)
   - Export SQLite data
   - Import to MySQL
   - Update `.env` database settings

4. **Deploy**
   - Backend: PHP hosting (cPanel, AWS, etc.)
   - Frontend: Static hosting (Vercel, Netlify, Cloudflare)
   - Or use Docker Compose for full-stack deployment

## 🤝 Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see LICENSE file for details.

## 👨‍💻 Author

**Tanishq Khandelwal**

## 🙏 Acknowledgments

- React and Vite communities
- PHP community
- All open-source contributors

---

**Built for the Take-Home Challenge** 🚀

**Note**: This implementation uses plain PHP and SQLite for rapid development and ease of setup. The codebase demonstrates full-stack capabilities, clean API design, and modern UI/UX principles. For production deployment with higher scalability requirements, consider migrating to CodeIgniter framework and MySQL database.
