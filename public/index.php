<?php

/**
 * TeamHub Backend API - SQLite Version
 * Simplified version using SQLite (no MySQL server needed)
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Initialize SQLite database
$dbPath = __DIR__ . '/../database/teamhub.sqlite';
$dbDir = dirname($dbPath);
if (!file_exists($dbDir)) {
    mkdir($dbDir, 0777, true);
}

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create tables if they don't exist
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            name TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS teams (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            created_by INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id)
        );
        
        CREATE TABLE IF NOT EXISTS team_members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            team_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            role TEXT DEFAULT 'member',
            joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE(team_id, user_id)
        );
        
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
        
        CREATE TABLE IF NOT EXISTS tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            description TEXT,
            status TEXT DEFAULT 'todo',
            assigned_to INTEGER,
            due_date DATE,
            created_by INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id)
        );
    ");
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// Helper functions
function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function generateToken($userId, $email)
{
    $payload = [
        'user_id' => $userId,
        'email' => $email,
        'exp' => time() + 86400
    ];
    return base64_encode(json_encode($payload));
}

function validateToken($token)
{
    try {
        $payload = json_decode(base64_decode($token), true);
        if ($payload && $payload['exp'] > time()) {
            return $payload;
        }
    } catch (Exception $e) {
        return null;
    }
    return null;
}

function getBearerToken()
{
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
            return $matches[1];
        }
    }
    return null;
}

function requireAuth()
{
    $token = getBearerToken();
    if (!$token) {
        jsonResponse(['error' => 'Unauthorized'], 401);
    }

    $payload = validateToken($token);
    if (!$payload) {
        jsonResponse(['error' => 'Invalid or expired token'], 401);
    }

    return $payload;
}

// Parse request
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Routes
try {
    // Auth routes
    if ($requestMethod === 'POST' && $path === '/api/auth/signup') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
            jsonResponse(['message' => 'Email, password, and name are required'], 400);
        }

        // Check if email exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            jsonResponse(['message' => 'Email already registered'], 409);
        }

        // Create user
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)");
        $stmt->execute([$data['email'], $hashedPassword, $data['name']]);

        $userId = $db->lastInsertId();
        $token = generateToken($userId, $data['email']);

        jsonResponse([
            'message' => 'User created successfully',
            'user' => [
                'id' => $userId,
                'email' => $data['email'],
                'name' => $data['name']
            ],
            'token' => $token
        ], 201);
    }

    if ($requestMethod === 'POST' && $path === '/api/auth/login') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['email']) || !isset($data['password'])) {
            jsonResponse(['message' => 'Email and password are required'], 400);
        }

        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            jsonResponse(['message' => 'Invalid credentials'], 401);
        }

        $token = generateToken($user['id'], $user['email']);
        unset($user['password_hash']);

        jsonResponse([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }

    if ($requestMethod === 'GET' && $path === '/api/auth/me') {
        $auth = requireAuth();

        $stmt = $db->prepare("SELECT id, email, name, created_at FROM users WHERE id = ?");
        $stmt->execute([$auth['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['user' => $user]);
    }

    // Team routes
    if ($requestMethod === 'GET' && $path === '/api/teams') {
        $auth = requireAuth();

        $stmt = $db->prepare("
            SELECT t.*, tm.role,
                   COUNT(DISTINCT p.id) as project_count,
                   COUNT(DISTINCT tm2.id) as member_count
            FROM teams t
            JOIN team_members tm ON t.id = tm.team_id
            LEFT JOIN team_members tm2 ON t.id = tm2.team_id
            LEFT JOIN projects p ON t.id = p.team_id
            WHERE tm.user_id = ?
            GROUP BY t.id
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$auth['user_id']]);
        $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(['teams' => $teams]);
    }

    if ($requestMethod === 'POST' && $path === '/api/teams') {
        $auth = requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name'])) {
            jsonResponse(['message' => 'Team name is required'], 400);
        }

        $db->beginTransaction();

        $stmt = $db->prepare("INSERT INTO teams (name, description, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$data['name'], $data['description'] ?? '', $auth['user_id']]);
        $teamId = $db->lastInsertId();

        // Add creator as owner
        $stmt = $db->prepare("INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, 'owner')");
        $stmt->execute([$teamId, $auth['user_id']]);

        $db->commit();

        $stmt = $db->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->execute([$teamId]);
        $team = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['message' => 'Team created', 'team' => $team], 201);
    }

    // Projects routes
    if (preg_match('#^/api/teams/(\d+)/projects$#', $path, $matches) && $requestMethod === 'GET') {
        $auth = requireAuth();
        $teamId = $matches[1];

        $stmt = $db->prepare("
            SELECT p.*, u.name as creator_name,
                   COUNT(DISTINCT t.id) as total_tasks,
                   COUNT(DISTINCT CASE WHEN t.status = 'done' THEN t.id END) as completed_tasks
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            LEFT JOIN tasks t ON p.id = t.project_id
            WHERE p.team_id = ?
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$teamId]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(['projects' => $projects]);
    }

    if (preg_match('#^/api/teams/(\d+)/projects$#', $path, $matches) && $requestMethod === 'POST') {
        $auth = requireAuth();
        $teamId = $matches[1];
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name'])) {
            jsonResponse(['message' => 'Project name is required'], 400);
        }

        $stmt = $db->prepare("INSERT INTO projects (team_id, name, description, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$teamId, $data['name'], $data['description'] ?? '', $auth['user_id']]);
        $projectId = $db->lastInsertId();

        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['message' => 'Project created', 'project' => $project], 201);
    }

    if (preg_match('#^/api/projects/(\d+)$#', $path, $matches) && $requestMethod === 'GET') {
        $auth = requireAuth();
        $projectId = $matches[1];

        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$project) {
            jsonResponse(['error' => 'Project not found'], 404);
        }

        jsonResponse(['project' => $project]);
    }

    if (preg_match('#^/api/projects/(\d+)$#', $path, $matches) && $requestMethod === 'PUT') {
        $auth = requireAuth();
        $projectId = $matches[1];
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name'])) {
            jsonResponse(['message' => 'Project name is required'], 400);
        }

        $stmt = $db->prepare("UPDATE projects SET name = ?, description = ? WHERE id = ?");
        $stmt->execute([$data['name'], $data['description'] ?? '', $projectId]);

        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['message' => 'Project updated', 'project' => $project]);
    }

    if (preg_match('#^/api/projects/(\d+)$#', $path, $matches) && $requestMethod === 'DELETE') {
        $auth = requireAuth();
        $projectId = $matches[1];

        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);

        jsonResponse(['message' => 'Project deleted']);
    }

    // Tasks routes
    if (preg_match('#^/api/projects/(\d+)/tasks$#', $path, $matches) && $requestMethod === 'GET') {
        $auth = requireAuth();
        $projectId = $matches[1];

        $stmt = $db->prepare("
            SELECT t.*, 
                   u1.name as assigned_to_name,
                   u2.name as created_by_name
            FROM tasks t
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            LEFT JOIN users u2 ON t.created_by = u2.id
            WHERE t.project_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$projectId]);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(['tasks' => $tasks]);
    }

    if (preg_match('#^/api/projects/(\d+)/tasks$#', $path, $matches) && $requestMethod === 'POST') {
        $auth = requireAuth();
        $projectId = $matches[1];
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['title'])) {
            jsonResponse(['message' => 'Task title is required'], 400);
        }

        $stmt = $db->prepare("INSERT INTO tasks (project_id, title, description, status, assigned_to, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $projectId,
            $data['title'],
            $data['description'] ?? '',
            $data['status'] ?? 'todo',
            $data['assigned_to'] ?? null,
            $data['due_date'] ?? null,
            $auth['user_id']
        ]);
        $taskId = $db->lastInsertId();

        $stmt = $db->prepare("
            SELECT t.*, 
                   u1.name as assigned_to_name,
                   u2.name as created_by_name
            FROM tasks t
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            LEFT JOIN users u2 ON t.created_by = u2.id
            WHERE t.id = ?
        ");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['message' => 'Task created', 'task' => $task], 201);
    }

    if (preg_match('#^/api/tasks/(\d+)$#', $path, $matches) && $requestMethod === 'PUT') {
        $auth = requireAuth();
        $taskId = $matches[1];
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['title'])) {
            jsonResponse(['message' => 'Task title is required'], 400);
        }

        $stmt = $db->prepare("UPDATE tasks SET title = ?, description = ?, status = ?, assigned_to = ?, due_date = ? WHERE id = ?");
        $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['status'] ?? 'todo',
            $data['assigned_to'] ?? null,
            $data['due_date'] ?? null,
            $taskId
        ]);

        $stmt = $db->prepare("
            SELECT t.*, 
                   u1.name as assigned_to_name,
                   u2.name as created_by_name
            FROM tasks t
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            LEFT JOIN users u2 ON t.created_by = u2.id
            WHERE t.id = ?
        ");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);

        jsonResponse(['message' => 'Task updated', 'task' => $task]);
    }

    if (preg_match('#^/api/tasks/(\d+)$#', $path, $matches) && $requestMethod === 'DELETE') {
        $auth = requireAuth();
        $taskId = $matches[1];

        $stmt = $db->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->execute([$taskId]);

        jsonResponse(['message' => 'Task deleted']);
    }

    // Team members route
    if (preg_match('#^/api/teams/(\d+)/members$#', $path, $matches) && $requestMethod === 'GET') {
        $auth = requireAuth();
        $teamId = $matches[1];

        $stmt = $db->prepare("
            SELECT tm.*, u.name as user_name, u.email as user_email
            FROM team_members tm
            JOIN users u ON tm.user_id = u.id
            WHERE tm.team_id = ?
            ORDER BY tm.joined_at DESC
        ");
        $stmt->execute([$teamId]);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(['members' => $members]);
    }

    // 404
    jsonResponse(['error' => 'Endpoint not found', 'path' => $path], 404);

} catch (PDOException $e) {
    jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
}
