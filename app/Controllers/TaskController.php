<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\TaskService;

/**
 * Task Controller
 * Handles task management operations
 */
class TaskController extends ResourceController
{
    protected $format = 'json';
    private TaskService $taskService;

    public function __construct()
    {
        $this->taskService = new TaskService();
    }

    /**
     * Get all tasks for a project
     * GET /api/projects/:projectId/tasks
     */
    public function index($projectId = null)
    {
        $userId = $this->request->userId;

        // Get query parameters for filtering
        $filters = [
            'status' => $this->request->getGet('status'),
            'assigned_to' => $this->request->getGet('assigned_to'),
        ];

        $tasks = $this->taskService->getProjectTasks($projectId, $userId, $filters);

        if ($tasks === false) {
            return $this->failNotFound('Project not found or access denied');
        }

        return $this->respond([
            'tasks' => $tasks,
        ]);
    }

    /**
     * Create a new task
     * POST /api/projects/:projectId/tasks
     */
    public function create($projectId = null)
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        // Validate required fields
        if (!isset($data['title'])) {
            return $this->fail('Task title is required', 400);
        }

        // Validate status if provided
        if (isset($data['status']) && !in_array($data['status'], ['todo', 'in_progress', 'done'])) {
            return $this->fail('Invalid status. Must be todo, in_progress, or done', 400);
        }

        $task = $this->taskService->createTask($data, $projectId, $userId);

        if (!$task) {
            return $this->fail('Failed to create task or access denied', 403);
        }

        return $this->respondCreated([
            'message' => 'Task created successfully',
            'task' => $task,
        ]);
    }

    /**
     * Get task details
     * GET /api/tasks/:id
     */
    public function show($id = null)
    {
        $userId = $this->request->userId;

        $task = $this->taskService->getTaskDetails($id, $userId);

        if (!$task) {
            return $this->failNotFound('Task not found or access denied');
        }

        return $this->respond([
            'task' => $task,
        ]);
    }

    /**
     * Update task
     * PUT /api/tasks/:id
     */
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        // Validate status if provided
        if (isset($data['status']) && !in_array($data['status'], ['todo', 'in_progress', 'done'])) {
            return $this->fail('Invalid status. Must be todo, in_progress, or done', 400);
        }

        $task = $this->taskService->updateTask($id, $data, $userId);

        if (!$task) {
            return $this->fail('Failed to update task or access denied', 403);
        }

        return $this->respond([
            'message' => 'Task updated successfully',
            'task' => $task,
        ]);
    }

    /**
     * Delete task
     * DELETE /api/tasks/:id
     */
    public function delete($id = null)
    {
        $userId = $this->request->userId;

        $result = $this->taskService->deleteTask($id, $userId);

        if (!$result) {
            return $this->fail('Failed to delete task or access denied', 403);
        }

        return $this->respond([
            'message' => 'Task deleted successfully',
        ]);
    }
}
