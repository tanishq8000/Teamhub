<?php

namespace App\Services;

use App\Models\TaskModel;
use App\Models\ProjectModel;
use App\Models\TeamMemberModel;

/**
 * Task Service
 * Business logic for task operations
 */
class TaskService
{
    private TaskModel $taskModel;
    private ProjectModel $projectModel;
    private TeamMemberModel $teamMemberModel;

    public function __construct()
    {
        $this->taskModel = new TaskModel();
        $this->projectModel = new ProjectModel();
        $this->teamMemberModel = new TeamMemberModel();
    }

    /**
     * Create a new task
     *
     * @param array $data
     * @param int $projectId
     * @param int $userId
     * @return array|false
     */
    public function createTask(array $data, int $projectId, int $userId)
    {
        // Get project to verify team membership
        $project = $this->projectModel->find($projectId);

        if (!$project) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $project['team_id'])) {
            return false;
        }

        // If assigned_to is set, verify they are team member
        if (isset($data['assigned_to']) && $data['assigned_to']) {
            if (!$this->teamMemberModel->isMember($data['assigned_to'], $project['team_id'])) {
                return false;
            }
        }

        $taskId = $this->taskModel->insert([
            'project_id' => $projectId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'todo',
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'created_by' => $userId,
        ]);

        if (!$taskId) {
            return false;
        }

        return $this->taskModel->getTaskWithDetails($taskId);
    }

    /**
     * Get project tasks
     *
     * @param int $projectId
     * @param int $userId
     * @param array $filters
     * @return array|false
     */
    public function getProjectTasks(int $projectId, int $userId, array $filters = [])
    {
        // Get project to verify team membership
        $project = $this->projectModel->find($projectId);

        if (!$project) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $project['team_id'])) {
            return false;
        }

        return $this->taskModel->getProjectTasks($projectId, $filters);
    }

    /**
     * Get task details
     *
     * @param int $taskId
     * @param int $userId
     * @return array|false
     */
    public function getTaskDetails(int $taskId, int $userId)
    {
        $task = $this->taskModel->getTaskWithDetails($taskId);

        if (!$task) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $task['team_id'])) {
            return false;
        }

        return $task;
    }

    /**
     * Update task
     *
     * @param int $taskId
     * @param array $data
     * @param int $userId
     * @return array|false
     */
    public function updateTask(int $taskId, array $data, int $userId)
    {
        $task = $this->taskModel->getTaskWithDetails($taskId);

        if (!$task) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $task['team_id'])) {
            return false;
        }

        $updateData = [];

        if (isset($data['title'])) {
            $updateData['title'] = $data['title'];
        }
        if (isset($data['description'])) {
            $updateData['description'] = $data['description'];
        }
        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }
        if (isset($data['due_date'])) {
            $updateData['due_date'] = $data['due_date'];
        }

        // Handle assignment
        if (isset($data['assigned_to'])) {
            if ($data['assigned_to'] && !$this->teamMemberModel->isMember($data['assigned_to'], $task['team_id'])) {
                return false;
            }
            $updateData['assigned_to'] = $data['assigned_to'];
        }

        if (empty($updateData)) {
            return $task;
        }

        if (!$this->taskModel->update($taskId, $updateData)) {
            return false;
        }

        return $this->taskModel->getTaskWithDetails($taskId);
    }

    /**
     * Delete task
     *
     * @param int $taskId
     * @param int $userId
     * @return bool
     */
    public function deleteTask(int $taskId, int $userId): bool
    {
        $task = $this->taskModel->getTaskWithDetails($taskId);

        if (!$task) {
            return false;
        }

        // Verify user is task creator or team owner
        if (
            $task['created_by'] !== $userId &&
            !$this->teamMemberModel->isOwner($userId, $task['team_id'])
        ) {
            return false;
        }

        return $this->taskModel->delete($taskId);
    }
}
