<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\TeamService;

/**
 * Team Controller
 * Handles team management operations
 */
class TeamController extends ResourceController
{
    protected $format = 'json';
    private TeamService $teamService;

    public function __construct()
    {
        $this->teamService = new TeamService();
    }

    /**
     * Get all teams for current user
     * GET /api/teams
     */
    public function index()
    {
        $userId = $this->request->userId;
        $teams = $this->teamService->getUserTeams($userId);

        return $this->respond([
            'teams' => $teams,
        ]);
    }

    /**
     * Create a new team
     * POST /api/teams
     */
    public function create()
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        // Validate required fields
        if (!isset($data['name'])) {
            return $this->fail('Team name is required', 400);
        }

        $team = $this->teamService->createTeam($data, $userId);

        if (!$team) {
            return $this->fail('Failed to create team', 500);
        }

        return $this->respondCreated([
            'message' => 'Team created successfully',
            'team' => $team,
        ]);
    }

    /**
     * Get team details
     * GET /api/teams/:id
     */
    public function show($id = null)
    {
        $userId = $this->request->userId;

        $team = $this->teamService->getTeamDetails($id, $userId);

        if (!$team) {
            return $this->failNotFound('Team not found or access denied');
        }

        return $this->respond([
            'team' => $team,
        ]);
    }

    /**
     * Get team members
     * GET /api/teams/:id/members
     */
    public function members($id = null)
    {
        $userId = $this->request->userId;

        $members = $this->teamService->getTeamMembers($id, $userId);

        if ($members === false) {
            return $this->failNotFound('Team not found or access denied');
        }

        return $this->respond([
            'members' => $members,
        ]);
    }

    /**
     * Invite user to team
     * POST /api/teams/:id/invite
     */
    public function invite($id = null)
    {
        $data = $this->request->getJSON(true);
        $userId = $this->request->userId;

        // Validate required fields
        if (!isset($data['email'])) {
            return $this->fail('Email is required', 400);
        }

        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Invalid email format', 400);
        }

        $result = $this->teamService->inviteUser($id, $data['email'], $userId);

        if (!$result) {
            return $this->fail('Failed to invite user or access denied', 403);
        }

        if (isset($result['error'])) {
            return $this->fail($result['error'], 409);
        }

        return $this->respondCreated($result);
    }
}
