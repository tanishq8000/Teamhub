<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\ProjectService;

/**
 * Project Controller
 * Handles project management operations
 */
class ProjectController extends ResourceController
{
    protected $format = 'json';
    private ProjectService $projectService;

    public function __construct()
    {
        $this->projectService = new ProjectService();
    }

    /**
     * Get all projects for a team
     * GET /api/teams/:teamId/projects
     */
    public function index($teamId = null)
    {
        $userId = $this->request->userId;
        $projects = $this->projectService->getTeamProjects($teamId, $userId);

        if ($projects === false) {
            return $this->failNotFound('Team not found or access denied');
        }

        return $this->respond([
            'projects' => $projects,
        ]);
    }

    /**
     * Create a new project
     * POST /api/teams/:teamId/projects
     */
    public function create($teamId = null)
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        // Validate required fields
        if (!isset($data['name'])) {
            return $this->fail('Project name is required', 400);
        }

        $project = $this->projectService->createProject($data, $teamId, $userId);

        if (!$project) {
            return $this->fail('Failed to create project or access denied', 403);
        }

        return $this->respondCreated([
            'message' => 'Project created successfully',
            'project' => $project,
        ]);
    }

    /**
     * Get project details
     * GET /api/projects/:id
     */
    public function show($id = null)
    {
        $userId = $this->request->userId;

        $project = $this->projectService->getProjectDetails($id, $userId);

        if (!$project) {
            return $this->failNotFound('Project not found or access denied');
        }

        return $this->respond([
            'project' => $project,
        ]);
    }

    /**
     * Update project
     * PUT /api/projects/:id
     */
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        $project = $this->projectService->updateProject($id, $data, $userId);

        if (!$project) {
            return $this->fail('Failed to update project or access denied', 403);
        }

        return $this->respond([
            'message' => 'Project updated successfully',
            'project' => $project,
        ]);
    }

    /**
     * Delete project
     * DELETE /api/projects/:id
     */
    public function delete($id = null)
    {
        $userId = $this->request->userId;

        $result = $this->projectService->deleteProject($id, $userId);

        if (!$result) {
            return $this->fail('Failed to delete project or access denied', 403);
        }

        return $this->respond([
            'message' => 'Project deleted successfully',
        ]);
    }
}
