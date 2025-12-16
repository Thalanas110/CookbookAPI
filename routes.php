<?php
/**
 * API Routes Definition
 * 
 * All API routes are defined here with their handlers and middleware.
 */

use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Controllers\AuthController;
use App\Controllers\UsersController;
use App\Controllers\CategoriesController;
use App\Controllers\RecipesController;
use App\Controllers\IngredientsController;
use App\Controllers\RatingsController;
use App\Controllers\FavoritesController;

return function (Router $router): void {
    // ============================================
    // PUBLIC ROUTES (No authentication required)
    // ============================================
    
    // Auth routes
    $router->post('/auth/register', [AuthController::class, 'register']);
    $router->post('/auth/login', [AuthController::class, 'login']);
    
    // Public recipe routes
    $router->get('/recipes', [RecipesController::class, 'index']);
    $router->get('/recipes/search', [RecipesController::class, 'search']);
    $router->get('/recipes/{id}', [RecipesController::class, 'show']);
    $router->get('/recipes/{id}/ratings', [RatingsController::class, 'index']);
    
    // Public category routes
    $router->get('/categories', [CategoriesController::class, 'index']);
    $router->get('/categories/{id}', [CategoriesController::class, 'show']);
    
    // Public ingredient routes
    $router->get('/ingredients', [IngredientsController::class, 'index']);
    $router->get('/ingredients/{id}', [IngredientsController::class, 'show']);
    
    // ============================================
    // AUTHENTICATED ROUTES (User login required)
    // ============================================
    $auth = [AuthMiddleware::class];
    
    // Auth management
    $router->get('/auth/me', [AuthController::class, 'me'], $auth);
    $router->post('/auth/logout', [AuthController::class, 'logout'], $auth);
    $router->put('/auth/password', [AuthController::class, 'changePassword'], $auth);
    
    // User profile routes
    $router->get('/users/{id}', [UsersController::class, 'show'], $auth);
    $router->put('/users/{id}', [UsersController::class, 'update'], $auth);
    
    // Recipe management (authenticated users)
    $router->post('/recipes', [RecipesController::class, 'store'], $auth);
    $router->put('/recipes/{id}', [RecipesController::class, 'update'], $auth);
    $router->delete('/recipes/{id}', [RecipesController::class, 'destroy'], $auth);
    $router->get('/recipes/my', [RecipesController::class, 'myRecipes'], $auth);
    
    // Ratings
    $router->post('/recipes/{id}/ratings', [RatingsController::class, 'store'], $auth);
    $router->get('/ratings/{id}', [RatingsController::class, 'show'], $auth);
    $router->put('/ratings/{id}', [RatingsController::class, 'update'], $auth);
    $router->delete('/ratings/{id}', [RatingsController::class, 'destroy'], $auth);
    
    // Favorites
    $router->get('/favorites', [FavoritesController::class, 'index'], $auth);
    $router->post('/favorites', [FavoritesController::class, 'store'], $auth);
    $router->post('/favorites/toggle', [FavoritesController::class, 'toggle'], $auth);
    $router->delete('/favorites/{id}', [FavoritesController::class, 'destroy'], $auth);
    $router->get('/recipes/{id}/favorite', [FavoritesController::class, 'check'], $auth);
    
    // Ingredient creation (authenticated users can add ingredients)
    $router->post('/ingredients', [IngredientsController::class, 'store'], $auth);
    
    // ============================================
    // ADMIN ROUTES (Admin role required)
    // ============================================
    $admin = [AuthMiddleware::class, AdminMiddleware::class];
    
    // User management (admin only)
    $router->get('/users', [UsersController::class, 'index'], $admin);
    $router->delete('/users/{id}', [UsersController::class, 'destroy'], $admin);
    
    // Category management (admin only)
    $router->post('/categories', [CategoriesController::class, 'store'], $admin);
    $router->put('/categories/{id}', [CategoriesController::class, 'update'], $admin);
    $router->delete('/categories/{id}', [CategoriesController::class, 'destroy'], $admin);
    
    // Ingredient management (admin only)
    $router->put('/ingredients/{id}', [IngredientsController::class, 'update'], $admin);
    $router->delete('/ingredients/{id}', [IngredientsController::class, 'destroy'], $admin);
};
