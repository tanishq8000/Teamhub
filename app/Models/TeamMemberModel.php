<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Team Member Model
 */
class TeamMemberModel extends Model
{
    protected $table = 'team_members';
    protected $primaryKey = 'id';
    protected $allowedFields = ['team_id', 'user_id', 'role'];
    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';

    protected $validationRules = [
        'team_id' => 'required|integer',
        'user_id' => 'required|integer',
        'role' => 'required|in_list[owner,member]',
    ];

    /**
     * Get team members with user details
     *
     * @param int $teamId
     * @return array
     */
    public function getTeamMembers(int $teamId): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('team_members tm');
        $builder->select('tm.*, u.name, u.email, u.created_at as user_created_at');
        $builder->join('users u', 'tm.user_id = u.id');
        $builder->where('tm.team_id', $teamId);
        $builder->orderBy('tm.role', 'DESC'); // owners first
        $builder->orderBy('tm.joined_at', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Check if user is member of team
     *
     * @param int $userId
     * @param int $teamId
     * @return bool
     */
    public function isMember(int $userId, int $teamId): bool
    {
        return $this->where('user_id', $userId)
            ->where('team_id', $teamId)
            ->countAllResults() > 0;
    }

    /**
     * Check if user is owner of team
     *
     * @param int $userId
     * @param int $teamId
     * @return bool
     */
    public function isOwner(int $userId, int $teamId): bool
    {
        return $this->where('user_id', $userId)
            ->where('team_id', $teamId)
            ->where('role', 'owner')
            ->countAllResults() > 0;
    }

    /**
     * Add member to team
     *
     * @param int $teamId
     * @param int $userId
     * @param string $role
     * @return int|false
     */
    public function addMember(int $teamId, int $userId, string $role = 'member')
    {
        // Check if already member
        if ($this->isMember($userId, $teamId)) {
            return false;
        }

        return $this->insert([
            'team_id' => $teamId,
            'user_id' => $userId,
            'role' => $role,
        ]);
    }

    /**
     * Remove member from team
     *
     * @param int $teamId
     * @param int $userId
     * @return bool
     */
    public function removeMember(int $teamId, int $userId): bool
    {
        return $this->where('team_id', $teamId)
            ->where('user_id', $userId)
            ->delete();
    }
}
