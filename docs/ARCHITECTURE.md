# TeamHub Architecture Overview

## 📐 System Architecture

TeamHub implements a **client-server architecture** with clear separation between frontend and backend layers.

```
┌─────────────────────────────────────────┐
│         Client Layer (React)             │
│  ┌──────────────────────────────────┐  │
│  │  UI Components & Pages           │  │
│  │  (Dashboard, ProjectDetails)     │  │
│  └──────────────────────────────────┘  │
│  ┌──────────────────────────────────┐  │
│  │  Service Layer (api.js)          │  │
│  │  (HTTP Client - Axios)           │  │
│  └──────────────────────────────────┘  │
└──────────────┬──────────────────────────┘
               │ HTTP/JSON
               │ JWT Auth
┌──────────────▼──────────────────────────┐
│       Server Layer (PHP)                 │
│  ┌──────────────────────────────────┐  │
│  │  API Router (index.php)          │  │
│  │  (All REST endpoints)            │  │
│  └──────────────────────────────────┘  │
│  ┌──────────────────────────────────┐  │
│  │  Business Logic                  │  │
│  │  (Auth, Validation, CRUD)        │  │
│  └──────────────────────────────────┘  │
└──────────────┬──────────────────────────┘
               │ PDO
┌──────────────▼──────────────────────────┐
│      Data Layer (SQLite)                 │
│  ┌──────────────────────────────────┐  │
│  │  teamhub.sqlite                  │  │
│  │  (Relational database)           │  │
│  └──────────────────────────────────┘  │
└─────────────────────────────────────────┘
```

## 🎯 Design Decisions

### 1. Technology Choices

#### Backend: Plain PHP + SQLite

**Why Plain PHP?**
- ✅ **Rapid Development**: Single file contains all API logic
- ✅ **Simple Deployment**: No framework dependencies
- ✅ **Easy Review**: All backend code in one place
- ✅ **Clear Flow**: Request → Router → Logic → Response

**Why SQLite?**
- ✅ **Zero Configuration**: No separate database server
- ✅ **Portability**: Single database file
- ✅ **Development Speed**: Auto-creates tables on first run
- ✅ **Solved Critical Issue**: Avoided MySQL port 3306 conflict
- ✅ **Sufficient for MVP**: Handles dozens of concurrent users

**Trade-offs**:
- ❌ Less modular than framework-based approach
- ❌ Harder to write unit tests
- ❌ Scalability concerns for very high traffic

**Production Migration Path**:
1. Migrate to CodeIgniter 4 for MVC structure
2. Switch to MySQL for better concurrency
3. Extract service classes for business logic
4. Add ORM layer for database abstraction

#### Frontend: React + Vite

**Why React?**
- ✅ Component-based architecture
- ✅ Strong ecosystem and community
- ✅ Hooks for state management

**Why Vite?**
- ✅ Lightning-fast HMR
- ✅ Optimized production builds
- ✅ Better DX than Create React App

### 2. Authentication Strategy

**JWT (JSON Web Tokens)**

**Benefits**:
- **Stateless**: No session storage on server
- **Scalable**: Works across multiple servers
- **Mobile-friendly**: Easy to use in mobile apps

### 3. Database Schema Design

**Normalization**: All tables are in 3NF (Third Normal Form)

**Key Principles**:
1. Referential Integrity: Foreign keys maintain consistency
2. Many-to-Many relationships: Junction tables
3. Audit Fields: created_at, updated_at
4. Enum Types: For status and role fields

## 🔐 Security Considerations

### Implemented

1. **Password Security**: bcrypt hashing
2. **SQL Injection Prevention**: Prepared statements
3. **CORS Configuration**: Whitelist specific origins
4. **Input Validation**: Server-side validation

### Future Improvements

1. Rate Limiting
2. HTTPS Only
3. CSRF Protection
4. CSP Headers

## 🎯 Conclusion

This architecture prioritizes development speed, simplicity, and functionality. Trade-offs were intentional to meet deadlines while delivering a complete, working application.

**Next Steps for Production**:
- Migrate to CodeIgniter 4
- Switch to MySQL
- Add service layer
- Implement testing suite
