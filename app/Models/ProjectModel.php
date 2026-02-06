<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Project Model
 */
class ProjectModel extends Model
{
    protected $table = 'projects';
    protected $primaryKey = 'id';
    protected $allowedFields = ['team_id', 'name', 'description', 'created_by'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'team_id' => 'required|integer',
        'name' => 'required|min_length[2]|max_length[255]',
        'created_by' => 'required|integer',
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Project name is required',
            'min_length' => 'Project name must be at least 2 characters',
        ],
    ];

    /**
     * Get project with details
     *
     * @param int $projectId
     * @return array|null
     */
    public function getProjectWithDetails(int $projectId): ?array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('projects p');
        $builder->select('p.*, t.name as team_name, u.name as creator_name, 
                         COUNT(DISTINCT CASE WHEN ta.status = "todo" THEN ta.id END) as todo_count,
                         COUNT(DISTINCT CASE WHEN ta.status = "in_progress" THEN ta.id END) as in_progress_count,
                         COUNT(DISTINCT CASE WHEN ta.status = "done" THEN ta.id END) as done_count,
                         COUNT(DISTINCT ta.id) as total_tasks');
        $builder->join('teams t', 'p.team_id = t.id', 'left');
        $builder->join('users u', 'p.created_by = u.id', 'left');
        $builder->join('tasks ta', 'p.id = ta.project_id', 'left');
        $builder->where('p.id', $projectId);
        $builder->groupBy('p.id');

        return $builder->get()->getRowArray();
    }

    /**
     * Get projects for a team
     *
     * @param int $teamId
     * @return array
     */
    public function getTeamProjects(int $teamId): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('projects p');
        $builder->select('p.*, u.name as creator_name,
                         COUNT(DISTINCT ta.id) as total_tasks,
                         COUNT(DISTINCT CASE WHEN ta.status = "done" THEN ta.id END) as completed_tasks');
        $builder->join('users u', 'p.created_by = u.id', 'left');
        $builder->join('tasks ta', 'p.id = ta.project_id', 'left');
        $builder->where('p.team_id', $teamId);
        $builder->groupBy('p.id');
        $builder->orderBy('p.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }
}
