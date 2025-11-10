<?php

/**
 * API Routes Definition
 * 
 * Define all API routes using the Router class.
 * Routes are registered with HTTP verb methods and can include middleware.
 * 
 * Syntax: Router::{method}(path, [ControllerClass, methodName], [middleware])
 */

// ============================================================================
// Authentication Routes (Public)
// ============================================================================

// Register a new user
Router::post('/auth/register', ['AuthController', 'register']);

// Login with credentials
Router::post('/auth/login', ['AuthController', 'login']);

// Logout current user
Router::post('/auth/logout', ['AuthController', 'logout']);

// Get current authenticated user
Router::get('/auth/me', ['AuthController', 'getCurrentUser'], ['auth']);

// ============================================================================
// Item Routes (Protected with auth middleware)
// ============================================================================

// List all items for authenticated user
Router::get('/items', ['ItemController', 'index'], ['auth']);

// Get a specific item by ID
Router::get('/items/{id}', ['ItemController', 'show'], ['auth']);

// Create a new item
Router::post('/items', ['ItemController', 'store'], ['auth']);

// Update an existing item
Router::put('/items/{id}', ['ItemController', 'update'], ['auth']);

// Delete an item
Router::delete('/items/{id}', ['ItemController', 'destroy'], ['auth']);
