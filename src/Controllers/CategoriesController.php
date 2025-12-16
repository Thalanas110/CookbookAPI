<?php
/**
 * Categories Controller
 * 
 * Handles recipe category management (CRUD operations).
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;

class CategoriesController extends Controller
{
    private Category $categoryModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->categoryModel = new Category();
    }
    
    /**
     * GET /categories
     * List all categories with recipe counts
     */
    public function index(): void
    {
        $categories = $this->categoryModel->allWithRecipeCount();
        $this->response->success($categories);
    }
    
    /**
     * GET /categories/{id}
     * Get a specific category
     */
    public function show(): void
    {
        $id = (int) $this->request->param('id');
        $category = $this->categoryModel->find($id);
        
        if (!$category) {
            $this->response->notFound('Category not found');
            return;
        }
        
        $this->response->success($category);
    }
    
    /**
     * POST /categories
     * Create a new category (admin only)
     */
    public function store(): void
    {
        if (!$this->validateRequired(['name'])) {
            return;
        }
        
        $name = $this->request->sanitize('name');
        $description = $this->request->input('description');
        $imageUrl = $this->request->input('image_url');
        
        // Check if name already exists
        if ($this->categoryModel->nameExists($name)) {
            $this->response->error('Category name already exists', 409);
            return;
        }
        
        $category = $this->categoryModel->create([
            'name' => $name,
            'description' => $description,
            'image_url' => $imageUrl,
        ]);
        
        $this->response->created($category, 'Category created successfully');
    }
    
    /**
     * PUT /categories/{id}
     * Update a category (admin only)
     */
    public function update(): void
    {
        $id = (int) $this->request->param('id');
        $category = $this->categoryModel->find($id);
        
        if (!$category) {
            $this->response->notFound('Category not found');
            return;
        }
        
        $data = $this->request->only(['name', 'description', 'image_url']);
        
        // Check if name already exists (exclude current)
        if (isset($data['name']) && $this->categoryModel->nameExists($data['name'], $id)) {
            $this->response->error('Category name already exists', 409);
            return;
        }
        
        $updatedCategory = $this->categoryModel->update($id, $data);
        
        $this->response->success($updatedCategory, 'Category updated successfully');
    }
    
    /**
     * DELETE /categories/{id}
     * Delete a category (admin only)
     */
    public function destroy(): void
    {
        $id = (int) $this->request->param('id');
        $category = $this->categoryModel->find($id);
        
        if (!$category) {
            $this->response->notFound('Category not found');
            return;
        }
        
        $this->categoryModel->delete($id);
        
        $this->response->success(null, 'Category deleted successfully');
    }
}
