<?php
/**
 * Ingredients Controller
 * 
 * Handles ingredient management (CRUD operations).
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Ingredient;

class IngredientsController extends Controller
{
    private Ingredient $ingredientModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->ingredientModel = new Ingredient();
    }
    
    /**
     * GET /ingredients
     * List all ingredients with optional search
     */
    public function index(): void
    {
        $search = $this->request->query('search');
        
        if ($search) {
            $ingredients = $this->ingredientModel->search($search);
        } else {
            $pagination = $this->getPagination();
            $ingredients = $this->ingredientModel->all($pagination['per_page'], $pagination['offset']);
        }
        
        $this->response->success($ingredients);
    }
    
    /**
     * GET /ingredients/{id}
     * Get a specific ingredient
     */
    public function show(): void
    {
        $id = (int) $this->request->param('id');
        $ingredient = $this->ingredientModel->find($id);
        
        if (!$ingredient) {
            $this->response->notFound('Ingredient not found');
            return;
        }
        
        $this->response->success($ingredient);
    }
    
    /**
     * POST /ingredients
     * Create a new ingredient
     */
    public function store(): void
    {
        if (!$this->validateRequired(['name'])) {
            return;
        }
        
        $name = $this->request->sanitize('name');
        $unit = $this->request->input('unit');
        
        // Check if name already exists
        if ($this->ingredientModel->nameExists($name)) {
            $this->response->error('Ingredient already exists', 409);
            return;
        }
        
        $ingredient = $this->ingredientModel->create([
            'name' => $name,
            'unit' => $unit,
        ]);
        
        $this->response->created($ingredient, 'Ingredient created successfully');
    }
    
    /**
     * PUT /ingredients/{id}
     * Update an ingredient (admin only)
     */
    public function update(): void
    {
        $id = (int) $this->request->param('id');
        $ingredient = $this->ingredientModel->find($id);
        
        if (!$ingredient) {
            $this->response->notFound('Ingredient not found');
            return;
        }
        
        $data = $this->request->only(['name', 'unit']);
        
        // Check if name already exists (exclude current)
        if (isset($data['name']) && $this->ingredientModel->nameExists($data['name'], $id)) {
            $this->response->error('Ingredient name already exists', 409);
            return;
        }
        
        // Sanitize name
        if (isset($data['name'])) {
            $data['name'] = htmlspecialchars(strip_tags(trim($data['name'])), ENT_QUOTES, 'UTF-8');
        }
        
        $updatedIngredient = $this->ingredientModel->update($id, $data);
        
        $this->response->success($updatedIngredient, 'Ingredient updated successfully');
    }
    
    /**
     * DELETE /ingredients/{id}
     * Delete an ingredient (admin only)
     */
    public function destroy(): void
    {
        $id = (int) $this->request->param('id');
        $ingredient = $this->ingredientModel->find($id);
        
        if (!$ingredient) {
            $this->response->notFound('Ingredient not found');
            return;
        }
        
        $this->ingredientModel->delete($id);
        
        $this->response->success(null, 'Ingredient deleted successfully');
    }
}
