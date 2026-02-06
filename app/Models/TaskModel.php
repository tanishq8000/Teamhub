<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Task Model
 */
class TaskModel extends Model
{
    protected $table = 'tasks';
    protected $primaryKey = 'id';
    protected $allowedFields = ['project_id', 'title', 'description', 'status', 'assigned_to', 'due_date', 'created_by'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'project_id' => 'required|integer',
        'title' => 'required|min_length[2]|max_length[255]',
        'status' => 'in_list[todo,in_progress,done]',
        'created_by' => 'required|integer',
    ];

    protected $validationMessages = [
        'title' => [
            'required' => 'Task title is required',
            'min_length' => 'Task title must be at least 2 characters',
        ],
        'status' => [
            'in_list' => 'Invalid task status',
        ],
    ];

    /**
     * Get task with details
     *
     * @param int $taskId
     * @return array|null
     */
    public function getTaskWithDetails(int $taskId): ?array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('tasks t');
        $builder->select('t.*, p.name as project_name, p.team_id,
                         u_assigned.name as assigned_to_name, u_assigned.email as assigned_to_email,
                         u_created.name as created_by_name');
        $builder->join('projects p', 't.project_id = p.id', 'left');
        $builder->join('users u_assigned', 't.assigned_to = u_assigned.id', 'left');
        $builder->join('users u_created', 't.created_by = u_created.id', 'left');
        $builder->where('t.id', $taskId);

        return $builder->get()->getRowArray();
    }

    /**
     * Get tasks for a project
     *
     * @param int $projectId
     * @param array $filters
     * @return array
     */
    public function getProjectTasks(int $projectId, array $filters = []): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('tasks t');
        $builder->select('t.*, 
                         u_assigned.name as assigned_to_name, u_assigned.email as assigned_to_email,
                         u_created.name as created_by_name');
        $builder->join('users u_assigned', 't.assigned_to = u_assigned.id', 'left');
        $builder->join('users u_created', 't.created_by = u_created.id', 'left');
        $builder->where('t.project_id', $projectId);

        // Apply filters
        if (isset($filters['status']) && !empty($filters['status'])) {
            $builder->where('t.status', $filters['status']);
        }

        if (isset($filters['assigned_to']) && !empty($filters['assigned_to'])) {
            $builder->where('t.assigned_to', $filters['assigned_to']);
        }

        $builder->orderBy('t.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Update task status
     *
     * @param int $taskId
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $taskId, string $status): bool
    {
        return $this->update($taskId, ['status' => $status]);
    }

    /**
     * Reassign task
     *
     * @param int $taskId
     * @param int|null $userId
     * @return bool
     */
    public function reassignTask(int $taskId, ?int $userId): bool
    {
        return $this->update($taskId, ['assigned_to' => $userId]);
    }
}
