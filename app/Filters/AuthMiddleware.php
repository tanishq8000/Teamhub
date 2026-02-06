<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use App\Libraries\JWTLibrary;

/**
 * Authentication Middleware
 * Validates JWT token and sets user data in request
 */
class AuthMiddleware implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $jwtLib = new JWTLibrary();

        // Get authorization header
        $authHeader = $request->getHeaderLine('Authorization');

        // Extract token
        $token = $jwtLib->extractTokenFromHeader($authHeader);

        if (!$token) {
            return service('response')
                ->setJSON(['error' => 'Authorization token required'])
                ->setStatusCode(401);
        }

        // Validate token
        $decoded = $jwtLib->validateToken($token);

        if (!$decoded) {
            return service('response')
                ->setJSON(['error' => 'Invalid or expired token'])
                ->setStatusCode(401);
        }

        // Set user data in request for controllers to use
        $request->userId = $decoded->user_id;
        $request->userEmail = $decoded->email;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after
    }
}
