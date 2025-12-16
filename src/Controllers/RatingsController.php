<?php
/**
 * Ratings Controller
 * 
 * Handles recipe ratings and reviews.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Rating;
use App\Models\Recipe;

class RatingsController extends Controller
{
    private Rating $ratingModel;
    private Recipe $recipeModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->ratingModel = new Rating();
        $this->recipeModel = new Recipe();
    }
    
    /**
     * GET /recipes/{id}/ratings
     * Get ratings for a recipe
     */
    public function index(): void
    {
        $recipeId = (int) $this->request->param('id');
        
        // Check if recipe exists
        if (!$this->recipeModel->exists($recipeId)) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        $pagination = $this->getPagination();
        $ratings = $this->ratingModel->getByRecipe(
            $recipeId,
            $pagination['per_page'],
            $pagination['offset']
        );
        $total = $this->ratingModel->countWhere('recipe_id', $recipeId);
        $average = $this->ratingModel->getAverageForRecipe($recipeId);
        
        $this->response->json([
            'success' => true,
            'data' => $ratings,
            'average_rating' => $average,
            'pagination' => [
                'current_page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => (int) ceil($total / $pagination['per_page']),
            ],
        ]);
    }
    
    /**
     * POST /recipes/{id}/ratings
     * Create or update a rating for a recipe
     */
    public function store(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        $recipeId = (int) $this->request->param('id');
        
        // Check if recipe exists
        if (!$this->recipeModel->exists($recipeId)) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        // Prevent rating own recipe
        $recipe = $this->recipeModel->find($recipeId);
        if ($recipe['user_id'] === $user['id']) {
            $this->response->error('You cannot rate your own recipe', 400);
            return;
        }
        
        if (!$this->validateRequired(['score'])) {
            return;
        }
        
        $score = (int) $this->request->input('score');
        $review = $this->request->input('review');
        
        // Validate score range
        if ($score < 1 || $score > 5) {
            $this->response->validationError(['score' => 'Score must be between 1 and 5']);
            return;
        }
        
        // Create or update rating
        $rating = $this->ratingModel->upsert($user['id'], $recipeId, $score, $review);
        
        $this->response->success($rating, 'Rating saved successfully');
    }
    
    /**
     * GET /ratings/{id}
     * Get a specific rating
     */
    public function show(): void
    {
        $id = (int) $this->request->param('id');
        $rating = $this->ratingModel->find($id);
        
        if (!$rating) {
            $this->response->notFound('Rating not found');
            return;
        }
        
        $this->response->success($rating);
    }
    
    /**
     * PUT /ratings/{id}
     * Update a rating
     */
    public function update(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $id = (int) $this->request->param('id');
        
        $rating = $this->ratingModel->find($id);
        
        if (!$rating) {
            $this->response->notFound('Rating not found');
            return;
        }
        
        // Check authorization: owner or admin
        if ($rating['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            $this->response->forbidden('You can only edit your own ratings');
            return;
        }
        
        $data = $this->request->only(['score', 'review']);
        
        // Validate score if provided
        if (isset($data['score'])) {
            $score = (int) $data['score'];
            if ($score < 1 || $score > 5) {
                $this->response->validationError(['score' => 'Score must be between 1 and 5']);
                return;
            }
            $data['score'] = $score;
        }
        
        $updatedRating = $this->ratingModel->update($id, $data);
        
        $this->response->success($updatedRating, 'Rating updated successfully');
    }
    
    /**
     * DELETE /ratings/{id}
     * Delete a rating
     */
    public function destroy(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $id = (int) $this->request->param('id');
        
        $rating = $this->ratingModel->find($id);
        
        if (!$rating) {
            $this->response->notFound('Rating not found');
            return;
        }
        
        // Check authorization: owner or admin
        if ($rating['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            $this->response->forbidden('You can only delete your own ratings');
            return;
        }
        
        $this->ratingModel->delete($id);
        
        $this->response->success(null, 'Rating deleted successfully');
    }
}
