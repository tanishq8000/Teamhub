# TeamHub Database Schema

## Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ teams : "creates"
    users ||--o{ team_members : "belongs to"
    users ||--o{ team_invitations : "invites"
    users ||--o{ projects : "creates"
    users ||--o{ tasks : "creates/assigned"
    
    teams ||--o{ team_members : "has"
    teams ||--o{ team_invitations : "has"
    teams ||--o{ projects : "contains"
    
    projects ||--o{ tasks : "contains"
    
    users {
        int id PK
        string email UK
        string password_hash
        string name
        timestamp created_at
        timestamp updated_at
    }
    
    teams {
        int id PK
        string name
        text description
        int created_by FK
        timestamp created_at
        timestamp updated_at
    }
    
    team_members {
        int id PK
        int team_id FK
        int user_id FK
        enum role
        timestamp joined_at
    }
    
    team_invitations {
        int id PK
        int team_id FK
        string email
        int invited_by FK
        enum status
        string token UK
        timestamp created_at
        timestamp expires_at
    }
    
    projects {
        int id PK
        int team_id FK
        string name
        text description
        int created_by FK
        timestamp created_at
        timestamp updated_at
    }
    
    tasks {
        int id PK
        int project_id FK
        string title
        text description
        enum status
        int assigned_to FK
        date due_date
        int created_by FK
        timestamp created_at
        timestamp updated_at
    }
```

## Table Descriptions

### users
Stores user account information with authentication credentials.

**Columns:**
- `id`: Primary key
- `email`: Unique email address for login
- `password_hash`: Bcrypt hashed password
- `name`: User's display name
- `created_at`, `updated_at`: Timestamps

**Indexes:**
- Primary key on `id`
- Unique index on `email`

---

### teams
Represents collaborative teams that contain projects and members.

**Columns:**
- `id`: Primary key
- `name`: Team name
- `description`: Optional team description
- `created_by`: Foreign key to users (team creator)
- `created_at`, `updated_at`: Timestamps

**Relationships:**
- Many-to-One with users (created_by)
- One-to-Many with team_members
- One-to-Many with projects

**Indexes:**
- Primary key on `id`
- Index on `created_by`

---

### team_members
Junction table implementing many-to-many relationship between users and teams.

**Columns:**
- `id`: Primary key
- `team_id`: Foreign key to teams
- `user_id`: Foreign key to users
- `role`: ENUM('owner', 'member') - user's role in the team
- `joined_at`: Timestamp when user joined

**Relationships:**
- Many-to-One with teams
- Many-to-One with users

**Constraints:**
- Unique constraint on (team_id, user_id) - prevents duplicate memberships

**Indexes:**
- Primary key on `id`
- Unique index on (team_id, user_id)
- Index on `team_id`
- Index on `user_id`

---

### team_invitations
Tracks team invitations sent to users (mock email system).

**Columns:**
- `id`: Primary key
- `team_id`: Foreign key to teams
- `email`: Email address of invitee
- `invited_by`: Foreign key to users (who sent the invitation)
- `status`: ENUM('pending', 'accepted', 'rejected')
- `token`: Unique token for invitation acceptance
- `created_at`: When invitation was sent
- `expires_at`: Invitation expiration date

**Relationships:**
- Many-to-One with teams
- Many-to-One with users (invited_by)

**Indexes:**
- Primary key on `id`
- Unique index on `token`
- Index on `email`
- Index on `status`

---

### projects
Projects belong to teams and contain tasks.

**Columns:**
- `id`: Primary key
- `team_id`: Foreign key to teams
- `name`: Project name
- `description`: Optional project description
- `created_by`: Foreign key to users (project creator)
- `created_at`, `updated_at`: Timestamps

**Relationships:**
- Many-to-One with teams
- Many-to-One with users (created_by)
- One-to-Many with tasks

**Indexes:**
- Primary key on `id`
- Index on `team_id`
- Index on `created_by`

---

### tasks
Individual tasks within projects.

**Columns:**
- `id`: Primary key
- `project_id`: Foreign key to projects
- `title`: Task title
- `description`: Optional detailed description
- `status`: ENUM('todo', 'in_progress', 'done')
- `assigned_to`: Foreign key to users (nullable)
- `due_date`: Task deadline (nullable)
- `created_by`: Foreign key to users (task creator)
- `created_at`, `updated_at`: Timestamps

**Relationships:**
- Many-to-One with projects
- Many-to-One with users (assigned_to) - nullable
- Many-to-One with users (created_by)

**Indexes:**
- Primary key on `id`
- Index on `project_id`
- Index on `assigned_to`
- Index on `status`
- Index on `due_date`

---

## Normalization

The schema follows **Third Normal Form (3NF)**:

1. **1NF**: All columns contain atomic values
2. **2NF**: No partial dependencies (all non-key attributes depend on the entire primary key)
3. **3NF**: No transitive dependencies (non-key attributes don't depend on other non-key attributes)

**Key Design Decisions:**

- **Many-to-Many Relationships**: team_members junction table allows users to belong to multiple teams
- **Cascade Deletes**: Deleting a team/project automatically removes related data
- **SET NULL**: Deleting a user doesn't delete their assigned tasks, just unassigns them
- **ENUM Types**: Used for status fields to enforce valid values at database level
- **Indexes**: Strategic indexes on foreign keys and frequently queried columns for performance
