<?php
/**
 * Recipes Controller
 * 
 * Handles recipe management including ingredients and instructions.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Recipe;
use App\Models\Category;
use App\Models\Favorite;

class RecipesController extends Controller
{
    private Recipe $recipeModel;
    private Category $categoryModel;
    private Favorite $favoriteModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->recipeModel = new Recipe();
        $this->categoryModel = new Category();
        $this->favoriteModel = new Favorite();
    }
    
    /**
     * GET /recipes
     * List recipes with pagination, search, and filtering
     */
    public function index(): void
    {
        $pagination = $this->getPagination();
        $search = $this->request->query('search');
        $categoryId = $this->request->query('category_id');
        
        $result = $this->recipeModel->paginate(
            $pagination['page'],
            $pagination['per_page'],
            $search,
            $categoryId ? (int) $categoryId : null
        );
        
        $this->response->paginated(
            $result['data'],
            $pagination['page'],
            $pagination['per_page'],
            $result['total']
        );
    }
    
    /**
     * GET /recipes/{id}
     * Get a specific recipe with all details
     */
    public function show(): void
    {
        $id = (int) $this->request->param('id');
        $recipe = $this->recipeModel->findWithDetails($id);
        
        if (!$recipe) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        // Add favorite status if user is authenticated
        $user = $GLOBALS['authenticated_user'] ?? null;
        if ($user) {
            $recipe['is_favorited'] = $this->favoriteModel->isFavorited($user['id'], $id);
        }
        
        $this->response->success($recipe);
    }
    
    /**
     * POST /recipes
     * Create a new recipe
     */
    public function store(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        if (!$this->validateRequired(['title'])) {
            return;
        }
        
        // Validate category if provided
        $categoryId = $this->request->input('category_id');
        if ($categoryId && !$this->categoryModel->exists((int) $categoryId)) {
            $this->response->validationError(['category_id' => 'Category not found']);
            return;
        }
        
        $data = [
            'user_id' => $user['id'],
            'category_id' => $categoryId,
            'title' => $this->request->sanitize('title'),
            'description' => $this->request->input('description'),
            'prep_time' => $this->request->input('prep_time'),
            'cook_time' => $this->request->input('cook_time'),
            'servings' => $this->request->input('servings'),
            'difficulty' => $this->request->input('difficulty', 'medium'),
            'image_url' => $this->request->input('image_url'),
        ];
        
        // Validate difficulty
        if (!in_array($data['difficulty'], ['easy', 'medium', 'hard'])) {
            $data['difficulty'] = 'medium';
        }
        
        $recipe = $this->recipeModel->create($data);
        
        if (!$recipe) {
            $this->response->error('Failed to create recipe', 500);
            return;
        }
        
        // Add ingredients if provided
        $ingredients = $this->request->input('ingredients');
        if (is_array($ingredients)) {
            $this->recipeModel->syncIngredients($recipe['id'], $ingredients);
        }
        
        // Add instructions if provided
        $instructions = $this->request->input('instructions');
        if (is_array($instructions)) {
            $this->recipeModel->syncInstructions($recipe['id'], $instructions);
        }
        
        // Get full recipe with details
        $recipe = $this->recipeModel->findWithDetails($recipe['id']);
        
        $this->response->created($recipe, 'Recipe created successfully');
    }
    
    /**
     * PUT /recipes/{id}
     * Update a recipe
     */
    public function update(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $id = (int) $this->request->param('id');
        
        $recipe = $this->recipeModel->find($id);
        
        if (!$recipe) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        // Check authorization: owner or admin
        if ($recipe['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            $this->response->forbidden('You can only edit your own recipes');
            return;
        }
        
        // Validate category if provided
        $categoryId = $this->request->input('category_id');
        if ($categoryId && !$this->categoryModel->exists((int) $categoryId)) {
            $this->response->validationError(['category_id' => 'Category not found']);
            return;
        }
        
        $data = $this->request->only([
            'category_id', 'title', 'description', 'prep_time',
            'cook_time', 'servings', 'difficulty', 'image_url'
        ]);
        
        // Validate difficulty
        if (isset($data['difficulty']) && !in_array($data['difficulty'], ['easy', 'medium', 'hard'])) {
            unset($data['difficulty']);
        }
        
        // Sanitize title
        if (isset($data['title'])) {
            $data['title'] = htmlspecialchars(strip_tags(trim($data['title'])), ENT_QUOTES, 'UTF-8');
        }
        
        $this->recipeModel->update($id, $data);
        
        // Update ingredients if provided
        $ingredients = $this->request->input('ingredients');
        if (is_array($ingredients)) {
            $this->recipeModel->syncIngredients($id, $ingredients);
        }
        
        // Update instructions if provided
        $instructions = $this->request->input('instructions');
        if (is_array($instructions)) {
            $this->recipeModel->syncInstructions($id, $instructions);
        }
        
        // Get updated recipe with details
        $recipe = $this->recipeModel->findWithDetails($id);
        
        $this->response->success($recipe, 'Recipe updated successfully');
    }
    
    /**
     * DELETE /recipes/{id}
     * Delete a recipe
     */
    public function destroy(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        $id = (int) $this->request->param('id');
        
        $recipe = $this->recipeModel->find($id);
        
        if (!$recipe) {
            $this->response->notFound('Recipe not found');
            return;
        }
        
        // Check authorization: owner or admin
        if ($recipe['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            $this->response->forbidden('You can only delete your own recipes');
            return;
        }
        
        $this->recipeModel->delete($id);
        
        $this->response->success(null, 'Recipe deleted successfully');
    }
    
    /**
     * GET /recipes/search
     * Search recipes by title and description
     */
    public function search(): void
    {
        $query = $this->request->query('q', '');
        
        if (strlen($query) < 2) {
            $this->response->validationError(['q' => 'Search query must be at least 2 characters']);
            return;
        }
        
        $limit = min(50, max(1, (int) $this->request->query('limit', 20)));
        $results = $this->recipeModel->search($query, $limit);
        
        $this->response->success($results);
    }
    
    /**
     * GET /recipes/my
     * Get current user's recipes
     */
    public function myRecipes(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Authentication required');
            return;
        }
        
        $pagination = $this->getPagination();
        $recipes = $this->recipeModel->getByUser(
            $user['id'],
            $pagination['per_page'],
            $pagination['offset']
        );
        $total = $this->recipeModel->countWhere('user_id', $user['id']);
        
        $this->response->paginated(
            $recipes,
            $pagination['page'],
            $pagination['per_page'],
            $total
        );
    }
}
