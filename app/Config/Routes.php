<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Default route
$routes->get('/', 'Home::index');

// Auth routes (public)
$routes->group('api/auth', function ($routes) {
    $routes->post('signup', 'AuthController::signup');
    $routes->post('login', 'AuthController::login');
    $routes->get('me', 'AuthController::me', ['filter' => 'auth']);
});

// Protected API routes
$routes->group('api', ['filter' => 'auth'], function ($routes) {
    // Team routes
    $routes->get('teams', 'TeamController::index');
    $routes->post('teams', 'TeamController::create');
    $routes->get('teams/(:num)', 'TeamController::show/$1');
    $routes->get('teams/(:num)/members', 'TeamController::members/$1');
    $routes->post('teams/(:num)/invite', 'TeamController::invite/$1');

    // Project routes
    $routes->get('teams/(:num)/projects', 'ProjectController::index/$1');
    $routes->post('teams/(:num)/projects', 'ProjectController::create/$1');
    $routes->get('projects/(:num)', 'ProjectController::show/$1');
    $routes->put('projects/(:num)', 'ProjectController::update/$1');
    $routes->delete('projects/(:num)', 'ProjectController::delete/$1');

    // Task routes
    $routes->get('projects/(:num)/tasks', 'TaskController::index/$1');
    $routes->post('projects/(:num)/tasks', 'TaskController::create/$1');
    $routes->get('tasks/(:num)', 'TaskController::show/$1');
    $routes->put('tasks/(:num)', 'TaskController::update/$1');
    $routes->delete('tasks/(:num)', 'TaskController::delete/$1');
});
