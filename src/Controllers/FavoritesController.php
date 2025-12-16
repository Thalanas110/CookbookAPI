<?php
/**
 * Favorites Controller
 * 
 * Handles user favorite recipes.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Favorite;
use App\Models\Recipe;

class FavoritesController extends Controller
{
    private Favorite $favoriteModel;
    private Recipe $recipeModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->favoriteModel = new Favorite();
        $this->recipeModel = new Recipe();
    }
    
    /**
     * GET /favorites
     * Get current user's favorite recipes
     */
    public function index(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        $pagination = $this->getPagination();
        $favorites = $this->favoriteModel->getByUser(
            $user['id'],
            $pagination['per_page'],
            $pagination['offset']
        );
        $total = $this->favoriteModel->countWhere('user_id', $user['id']);
        
        $this->response->paginated(
            $favorites,
            $pagination['page'],
            $pagination['per_page'],
            $total
        );
    }
    
    /**
     * POST /favorites
     * Add a recipe to favorites
     */
    public function store(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        if (!$this->validateRequired(['recipe_id'])) {
            return;
        }
        
        $recipeId = (int) $this->request->input('recipe_id');
        
        // Check if recipe exists
        if (!$this->recipeModel->exists($recipeId)) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        // Check if already favorited
        if ($this->favoriteModel->isFavorited($user['id'], $recipeId)) {
            $this->response->error('Recipe already in favorites', 409);
            return;
        }
        
        $favorite = $this->favoriteModel->create([
            'user_id' => $user['id'],
            'recipe_id' => $recipeId,
        ]);
        
        $this->response->created($favorite, 'Recipe added to favorites');
    }
    
    /**
     * POST /favorites/toggle
     * Toggle a recipe's favorite status
     */
    public function toggle(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        if (!$this->validateRequired(['recipe_id'])) {
            return;
        }
        
        $recipeId = (int) $this->request->input('recipe_id');
        
        // Check if recipe exists
        if (!$this->recipeModel->exists($recipeId)) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        $result = $this->favoriteModel->toggle($user['id'], $recipeId);
        
        $message = $result['favorited'] ? 'Recipe added to favorites' : 'Recipe removed from favorites';
        $this->response->success($result, $message);
    }
    
    /**
     * DELETE /favorites/{id}
     * Remove a recipe from favorites
     */
    public function destroy(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $id = (int) $this->request->param('id');
        
        $favorite = $this->favoriteModel->find($id);
        
        if (!$favorite) {
            $this->response->notFound('Favorite not found');
            return;
        }
        
        // Check authorization
        if ($favorite['user_id'] !== $user['id']) {
            $this->response->forbidden('You can only remove your own favorites');
            return;
        }
        
        $this->favoriteModel->delete($id);
        
        $this->response->success(null, 'Recipe removed from favorites');
    }
    
    /**
     * GET /recipes/{id}/favorite
     * Check if a recipe is favorited
     */
    public function check(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $recipeId = (int) $this->request->param('id');
        
        if (!$user) {
            $this->response->success(['is_favorited' => false]);
            return;
        }
        
        $isFavorited = $this->favoriteModel->isFavorited($user['id'], $recipeId);
        
        $this->response->success(['is_favorited' => $isFavorited]);
    }
}
