<?php

namespace App\Services;

use App\Models\TeamModel;
use App\Models\TeamMemberModel;
use App\Models\UserModel;

/**
 * Team Service
 * Business logic for team operations
 */
class TeamService
{
    private TeamModel $teamModel;
    private TeamMemberModel $teamMemberModel;
    private UserModel $userModel;

    public function __construct()
    {
        $this->teamModel = new TeamModel();
        $this->teamMemberModel = new TeamMemberModel();
        $this->userModel = new UserModel();
    }

    /**
     * Create a new team
     *
     * @param array $data
     * @param int $userId
     * @return array|false
     */
    public function createTeam(array $data, int $userId)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        // Create team
        $teamId = $this->teamModel->insert([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'created_by' => $userId,
        ]);

        if (!$teamId) {
            $db->transRollback();
            return false;
        }

        // Add creator as owner
        $this->teamMemberModel->addMember($teamId, $userId, 'owner');

        $db->transComplete();

        if ($db->transStatus() === false) {
            return false;
        }

        return $this->teamModel->getTeamWithDetails($teamId);
    }

    /**
     * Invite user to team (mock email)
     *
     * @param int $teamId
     * @param string $email
     * @param int $invitedBy
     * @return array|false
     */
    public function inviteUser(int $teamId, string $email, int $invitedBy)
    {
        // Check if inviter is team member
        if (!$this->teamMemberModel->isMember($invitedBy, $teamId)) {
            return false;
        }

        // Check if user exists
        $user = $this->userModel->findByEmail($email);

        if ($user) {
            // If user exists, add them directly
            $memberId = $this->teamMemberModel->addMember($teamId, $user['id'], 'member');

            if (!$memberId) {
                return ['error' => 'User is already a member of this team'];
            }

            return [
                'message' => 'User added to team successfully',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                ],
            ];
        }

        // Mock invitation - in real app, send email
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

        $db = \Config\Database::connect();
        $builder = $db->table('team_invitations');
        $invitationId = $builder->insert([
            'team_id' => $teamId,
            'email' => $email,
            'invited_by' => $invitedBy,
            'token' => $token,
            'expires_at' => $expiresAt,
        ]);

        if (!$invitationId) {
            return false;
        }

        // Mock: log invitation instead of sending email
        log_message('info', "Team invitation sent to {$email} for team {$teamId}. Token: {$token}");

        return [
            'message' => 'Invitation sent successfully (mock)',
            'email' => $email,
            'token' => $token, // In production, don't return this
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Get team members
     *
     * @param int $teamId
     * @param int $userId
     * @return array|false
     */
    public function getTeamMembers(int $teamId, int $userId)
    {
        // Check if user is team member
        if (!$this->teamMemberModel->isMember($userId, $teamId)) {
            return false;
        }

        return $this->teamMemberModel->getTeamMembers($teamId);
    }

    /**
     * Get user's teams
     *
     * @param int $userId
     * @return array
     */
    public function getUserTeams(int $userId): array
    {
        return $this->teamModel->getUserTeams($userId);
    }

    /**
     * Get team details
     *
     * @param int $teamId
     * @param int $userId
     * @return array|false
     */
    public function getTeamDetails(int $teamId, int $userId)
    {
        // Check if user is team member
        if (!$this->teamMemberModel->isMember($userId, $teamId)) {
            return false;
        }

        return $this->teamModel->getTeamWithDetails($teamId);
    }
}
