# TeamHub Database Schema

## Overview

TeamHub uses **SQLite** as its database engine with a normalized relational schema. All tables follow Third Normal Form (3NF) and use foreign keys to maintain referential integrity.

**Database File**: `database/teamhub.sqlite`  
**Auto-created**: Yes (on first application run)

---

## Entity Relationship Diagram

```
┌──────────────┐
│    users     │
│──────────────│
│ id (PK)      │◄──────┐
│ email        │       │
│ password_hash│       │
│ name         │       │
│ created_at   │       │
│ updated_at   │       │
└──────────────┘       │
       │               │
       │ created_by    │ user_id
       │               │
       ▼               │
┌──────────────┐       │
│    teams     │       │
│──────────────│       │
│ id (PK)      │◄──────┼──────────┐
│ name         │       │          │
│ description  │       │          │
│ created_by   │───────┘          │
│ created_at   │                  │
│ updated_at   │                  │
└──────────────┘                  │
       │                          │
       │ team_id                  │ team_id
       │                          │
       ▼                          │
┌──────────────┐          ┌──────────────┐
│  projects    │          │team_members  │
│──────────────│          │──────────────│
│ id (PK)      │◄─────┐   │ id (PK)      │
│ team_id (FK) │      │   │ team_id (FK) │──────┘
│ name         │      │   │ user_id (FK) │
│ description  │      │   │ role         │
│ created_by   │      │   │ created_at   │
│ created_at   │      │   └──────────────┘
│ updated_at   │      │
└──────────────┘      │
       │              │
       │ project_id   │
       │              │
       ▼              │
┌──────────────┐      │
│    tasks     │      │
│──────────────│      │
│ id (PK)      │      │
│ project_id   │──────┘
│ title        │
│ description  │
│ status       │
│ assigned_to  │
│ due_date     │
│ created_by   │
│ created_at   │
│ updated_at   │
└──────────────┘
```

---

## Table Schemas

### 1. users

**Description**: Stores user account information and authentication credentials.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTO_INCREMENT | Unique user identifier |
| email | TEXT | UNIQUE, NOT NULL | User's email address (login) |
| password_hash | TEXT | NOT NULL | Bcrypt hashed password |
| name | TEXT | NOT NULL | User's full name |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Account creation timestamp |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Last update timestamp |

**Indexes**:
- Primary key on `id`
- Unique index on `email`

---

### 2. teams

**Description**: Represents collaborative teams that contain projects.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTO_INCREMENT | Unique team identifier |
| name | TEXT | NOT NULL | Team name |
| description | TEXT | NULL | Team description (optional) |
| created_by | INTEGER | FOREIGN KEY → users(id) | User who created the team |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Team creation timestamp |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Last update timestamp |

**Relationships**:
- `created_by` → `users.id` (many-to-one)
- Many-to-many with `users` via `team_members`

---

### 3. team_members

**Description**: Junction table for the many-to-many relationship between users and teams.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTO_INCREMENT | Unique membership identifier |
| team_id | INTEGER | FOREIGN KEY → teams(id) | Reference to team |
| user_id | INTEGER | FOREIGN KEY → users(id) | Reference to user |
| role | TEXT | CHECK IN ('owner', 'member') | User's role in team |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Membership creation timestamp |

**Relationships**:
- `team_id` → `teams.id` (many-to-one)
- `user_id` → `users.id` (many-to-one)

**Unique Constraint**: Composite unique on `(team_id, user_id)` - prevents duplicate memberships

---

### 4. projects

**Description**: Projects within teams that contain tasks.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTO_INCREMENT | Unique project identifier |
| team_id | INTEGER | FOREIGN KEY → teams(id) | Team this project belongs to |
| name | TEXT | NOT NULL | Project name |
| description | TEXT | NULL | Project description (optional) |
| created_by | INTEGER | FOREIGN KEY → users(id) | User who created project |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Project creation timestamp |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Last update timestamp |

**Relationships**:
- `team_id` → `teams.id` (many-to-one)
- `created_by` → `users.id` (many-to-one)

---

### 5. tasks

**Description**: Individual tasks within projects.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INTEGER | PRIMARY KEY, AUTO_INCREMENT | Unique task identifier |
| project_id | INTEGER | FOREIGN KEY → projects(id) | Project this task belongs to |
| title | TEXT | NOT NULL | Task title |
| description | TEXT | NULL | Detailed task description |
| status | TEXT | CHECK IN ('todo', 'in_progress', 'done'), DEFAULT 'todo' | Task status |
| assigned_to | INTEGER | FOREIGN KEY → users(id), NULL | User assigned to task (optional) |
| due_date | DATE | NULL | Task due date (optional) |
| created_by | INTEGER | FOREIGN KEY → users(id) | User who created task |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Task creation timestamp |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP | Last update timestamp |

**Relationships**:
- `project_id` → `projects.id` (many-to-one)
- `assigned_to` → `users.id` (many-to-one, nullable)
- `created_by` → `users.id` (many-to-one)

**Status Values**:
- `todo` - Not started
- `in_progress` - Currently being worked on
- `done` - Completed

---

## Relationships Summary

### One-to-Many

1. **users → teams**: One user can create many teams
   - `teams.created_by` → `users.id`

2. **teams → projects**: One team can have many projects
   - `projects.team_id` → `teams.id`

3. **projects → tasks**: One project can have many tasks
   - `tasks.project_id` → `projects.id`

4. **users → tasks (creator)**: One user can create many tasks
   - `tasks.created_by` → `users.id`

5. **users → tasks (assignee)**: One user can be assigned many tasks
   - `tasks.assigned_to` → `users.id`

### Many-to-Many

1. **users ↔ teams**: Users can belong to multiple teams, teams can have multiple users
   - Via `team_members` junction table
   - Includes `role` field (owner/member)

---

## Database Creation Script

The database is **automatically created** when the application first runs. Here's the equivalent SQL:

```sql
-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    name TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Teams table
CREATE TABLE IF NOT EXISTS teams (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    created_by INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Team members junction table
CREATE TABLE IF NOT EXISTS team_members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    team_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    role TEXT CHECK(role IN ('owner', 'member')) DEFAULT 'member',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(team_id, user_id)
);

-- Projects table
CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    team_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    description TEXT,
    created_by INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tasks table
CREATE TABLE IF NOT EXISTS tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT,
    status TEXT CHECK(status IN ('todo', 'in_progress', 'done')) DEFAULT 'todo',
    assigned_to INTEGER,
    due_date DATE,
    created_by INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);
```

---

## Indexes

**Automatic Indexes** (created by SQLite):
- Primary keys on all tables
- Unique constraint on `users.email`
- Unique constraint on `team_members(team_id, user_id)`

**Recommended Additional Indexes** (for production):
```sql
-- Speed up team member lookups
CREATE INDEX idx_team_members_user ON team_members(user_id);

-- Speed up project queries by team
CREATE INDEX idx_projects_team ON projects(team_id);

-- Speed up task queries by project and status
CREATE INDEX idx_tasks_project_status ON tasks(project_id, status);

-- Speed up task queries by assignee
CREATE INDEX idx_tasks_assigned ON tasks(assigned_to);
```

---

## Data Integrity

### Cascade Deletes

- **Delete team** → Deletes all team_members, projects, and tasks
- **Delete project** → Deletes all tasks
- **Delete user from team_members** → Preserves user and team

### SET NULL on Delete

- **Delete user (assignee)** → Tasks assigned to that user get `assigned_to = NULL`

---

## Migration to MySQL

If migrating from SQLite to MySQL, key changes needed:

1. **AUTO_INCREMENT syntax**:
   ```sql
   -- SQLite
   id INTEGER PRIMARY KEY AUTOINCREMENT
   
   -- MySQL
   id INT AUTO_INCREMENT PRIMARY KEY
   ```

2. **DATETIME defaults**:
   ```sql
   -- MySQL requires explicit ON UPDATE
   updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
   ```

3. **TEXT types**:
   ```sql
   -- Replace TEXT with VARCHAR or specific sizes
   email VARCHAR(255)
   description TEXT
   ```

4. **ENUM types**:
   ```sql
   -- MySQL has native ENUM
   role ENUM('owner', 'member') DEFAULT 'member'
   status ENUM('todo', 'in_progress', 'done') DEFAULT 'todo'
   ```

---

## Sample Queries

### Get all projects for a user with task counts

```sql
SELECT 
    p.*,
    COUNT(DISTINCT t.id) as total_tasks,
    SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as completed_tasks
FROM projects p
LEFT JOIN tasks t ON p.id = t.project_id
INNER JOIN team_members tm ON p.team_id = tm.team_id
WHERE tm.user_id = ?
GROUP BY p.id
ORDER BY p.created_at DESC;
```

### Get tasks for a project with assignee names

```sql
SELECT 
    t.*,
    u.name as assigned_to_name,
    c.name as created_by_name
FROM tasks t
LEFT JOIN users u ON t.assigned_to = u.id
LEFT JOIN users c ON t.created_by = c.id
WHERE t.project_id = ?
ORDER BY 
    CASE t.status
        WHEN 'todo' THEN 1
        WHEN 'in_progress' THEN 2
        WHEN 'done' THEN 3
    END,
    t.created_at DESC;
```

---

## Database Location

- **Development**: `database/teamhub.sqlite`
- **Production**: Can be configured via environment variable or moved to dedicated database server with MySQL migration

---

## Backup & Restore

### SQLite Backup

```bash
# Backup
cp database/teamhub.sqlite database/backups/teamhub_$(date +%Y%m%d).sqlite

# Restore
cp database/backups/teamhub_20240101.sqlite database/teamhub.sqlite
```

### Export to SQL

```bash
sqlite3 database/teamhub.sqlite .dump > backup.sql
```

---

This schema provides a solid foundation for a collaborative project management system with proper normalization, referential integrity, and scalability for future enhancements.
