<?php

namespace App\Services;

use App\Models\ProjectModel;
use App\Models\TeamMemberModel;

/**
 * Project Service
 * Business logic for project operations
 */
class ProjectService
{
    private ProjectModel $projectModel;
    private TeamMemberModel $teamMemberModel;

    public function __construct()
    {
        $this->projectModel = new ProjectModel();
        $this->teamMemberModel = new TeamMemberModel();
    }

    /**
     * Create a new project
     *
     * @param array $data
     * @param int $teamId
     * @param int $userId
     * @return array|false
     */
    public function createProject(array $data, int $teamId, int $userId)
    {
        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $teamId)) {
            return false;
        }

        $projectId = $this->projectModel->insert([
            'team_id' => $teamId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'created_by' => $userId,
        ]);

        if (!$projectId) {
            return false;
        }

        return $this->projectModel->getProjectWithDetails($projectId);
    }

    /**
     * Get team projects
     *
     * @param int $teamId
     * @param int $userId
     * @return array|false
     */
    public function getTeamProjects(int $teamId, int $userId)
    {
        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $teamId)) {
            return false;
        }

        return $this->projectModel->getTeamProjects($teamId);
    }

    /**
     * Get project details
     *
     * @param int $projectId
     * @param int $userId
     * @return array|false
     */
    public function getProjectDetails(int $projectId, int $userId)
    {
        $project = $this->projectModel->getProjectWithDetails($projectId);

        if (!$project) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $project['team_id'])) {
            return false;
        }

        return $project;
    }

    /**
     * Update project
     *
     * @param int $projectId
     * @param array $data
     * @param int $userId
     * @return array|false
     */
    public function updateProject(int $projectId, array $data, int $userId)
    {
        $project = $this->projectModel->find($projectId);

        if (!$project) {
            return false;
        }

        // Verify user is team member
        if (!$this->teamMemberModel->isMember($userId, $project['team_id'])) {
            return false;
        }

        $updateData = [];
        if (isset($data['name'])) {
            $updateData['name'] = $data['name'];
        }
        if (isset($data['description'])) {
            $updateData['description'] = $data['description'];
        }

        if (empty($updateData)) {
            return $project;
        }

        if (!$this->projectModel->update($projectId, $updateData)) {
            return false;
        }

        return $this->projectModel->getProjectWithDetails($projectId);
    }

    /**
     * Delete project
     *
     * @param int $projectId
     * @param int $userId
     * @return bool
     */
    public function deleteProject(int $projectId, int $userId): bool
    {
        $project = $this->projectModel->find($projectId);

        if (!$project) {
            return false;
        }

        // Verify user is owner or project creator
        if (
            $project['created_by'] !== $userId &&
            !$this->teamMemberModel->isOwner($userId, $project['team_id'])
        ) {
            return false;
        }

        return $this->projectModel->delete($projectId);
    }
}
