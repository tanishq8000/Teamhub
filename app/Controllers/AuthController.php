<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\UserModel;
use App\Libraries\JWTLibrary;

/**
 * Authentication Controller
 * Handles user signup, login, and token management
 */
class AuthController extends ResourceController
{
    protected $format = 'json';

    /**
     * User signup
     * POST /api/auth/signup
     */
    public function signup()
    {
        $userModel = new UserModel();

        // Get request data
        $data = $this->request->getJSON(true);

        // Validate required fields
        if (!isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
            return $this->fail('Email, password, and name are required', 400);
        }

        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Invalid email format', 400);
        }

        // Check if email already exists
        if ($userModel->findByEmail($data['email'])) {
            return $this->fail('Email already registered', 409);
        }

        // Validate password length
        if (strlen($data['password']) < 6) {
            return $this->fail('Password must be at least 6 characters', 400);
        }

        // Create user
        $userId = $userModel->createUser([
            'email' => $data['email'],
            'password' => $data['password'],
            'name' => $data['name'],
        ]);

        if (!$userId) {
            return $this->fail('Failed to create user', 500);
        }

        // Generate JWT token
        $jwtLib = new JWTLibrary();
        $token = $jwtLib->generateToken($userId, $data['email']);

        // Get created user
        $user = $userModel->find($userId);
        unset($user['password_hash']);

        return $this->respondCreated([
            'message' => 'User created successfully',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * User login
     * POST /api/auth/login
     */
    public function login()
    {
        $userModel = new UserModel();

        // Get request data
        $data = $this->request->getJSON(true);

        // Validate required fields
        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->fail('Email and password are required', 400);
        }

        // Find user by email
        $user = $userModel->findByEmail($data['email']);

        if (!$user) {
            return $this->fail('Invalid credentials', 401);
        }

        // Verify password
        if (!$userModel->verifyPassword($data['password'], $user['password_hash'])) {
            return $this->fail('Invalid credentials', 401);
        }

        // Generate JWT token
        $jwtLib = new JWTLibrary();
        $token = $jwtLib->generateToken($user['id'], $user['email']);

        // Remove password from response
        unset($user['password_hash']);

        return $this->respond([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Get current user profile
     * GET /api/auth/me
     */
    public function me()
    {
        $userModel = new UserModel();

        // Get user ID from request (set by AuthMiddleware)
        $userId = $this->request->userId;

        $user = $userModel->find($userId);

        if (!$user) {
            return $this->failNotFound('User not found');
        }

        unset($user['password_hash']);

        return $this->respond([
            'user' => $user,
        ]);
    }
}
