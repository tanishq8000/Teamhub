<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Team Model
 */
class TeamModel extends Model
{
    protected $table = 'teams';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'description', 'created_by'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[255]',
        'created_by' => 'required|integer',
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Team name is required',
            'min_length' => 'Team name must be at least 2 characters',
        ],
    ];

    /**
     * Get team with member count
     *
     * @param int $teamId
     * @return array|null
     */
    public function getTeamWithDetails(int $teamId): ?array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('teams t');
        $builder->select('t.*, u.name as creator_name, COUNT(DISTINCT tm.id) as member_count, COUNT(DISTINCT p.id) as project_count');
        $builder->join('users u', 't.created_by = u.id', 'left');
        $builder->join('team_members tm', 't.id = tm.team_id', 'left');
        $builder->join('projects p', 't.id = p.team_id', 'left');
        $builder->where('t.id', $teamId);
        $builder->groupBy('t.id');

        return $builder->get()->getRowArray();
    }

    /**
     * Get teams for a user
     *
     * @param int $userId
     * @return array
     */
    public function getUserTeams(int $userId): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('teams t');
        $builder->select('t.*, tm.role, COUNT(DISTINCT p.id) as project_count, COUNT(DISTINCT tm2.id) as member_count');
        $builder->join('team_members tm', 't.id = tm.team_id');
        $builder->join('team_members tm2', 't.id = tm2.team_id', 'left');
        $builder->join('projects p', 't.id = p.team_id', 'left');
        $builder->where('tm.user_id', $userId);
        $builder->groupBy('t.id');
        $builder->orderBy('t.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }
}
