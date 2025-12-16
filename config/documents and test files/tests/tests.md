# Cookbook API - Test Cases

Comprehensive test cases for the Cookbook REST API including positive and negative testing.

**Base URL**: `http://localhost/cookbook`

---

## 🔐 Authentication Tests

### POST /auth/register

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Register valid user | `{"name":"John Doe","email":"john@example.com","password":"password123"}` | 201, returns user + token |
| 2 | Register with minimum password (6 chars) | `{"name":"Jane","email":"jane@example.com","password":"123456"}` | 201, success |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 3 | Missing name | `{"email":"test@example.com","password":"password123"}` | 422, missing_fields: name |
| 4 | Missing email | `{"name":"Test","password":"password123"}` | 422, missing_fields: email |
| 5 | Missing password | `{"name":"Test","email":"test@example.com"}` | 422, missing_fields: password |
| 6 | Invalid email format | `{"name":"Test","email":"invalid-email","password":"password123"}` | 422, Invalid email format |
| 7 | Password too short (<6) | `{"name":"Test","email":"test2@example.com","password":"12345"}` | 422, Password must be at least 6 characters |
| 8 | Duplicate email | `{"name":"Test","email":"john@example.com","password":"password123"}` | 409, Email already registered |
| 9 | Empty body | `{}` | 422, missing_fields |

---

### POST /auth/login

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Login with valid credentials | `{"email":"john@example.com","password":"password123"}` | 200, returns user + token |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 2 | Wrong password | `{"email":"john@example.com","password":"wrongpassword"}` | 401, Invalid email or password |
| 3 | Non-existent email | `{"email":"nobody@example.com","password":"password123"}` | 401, Invalid email or password |
| 4 | Missing email | `{"password":"password123"}` | 422, missing_fields: email |
| 5 | Missing password | `{"email":"john@example.com"}` | 422, missing_fields: password |
| 6 | Empty body | `{}` | 422, missing_fields |

---

### GET /auth/me

#### ✅ Positive Tests

| # | Test Case | Headers | Expected |
|---|-----------|---------|----------|
| 1 | Get current user with valid token | `Authorization: Bearer {valid_token}` | 200, returns user data |

#### ❌ Negative Tests

| # | Test Case | Headers | Expected |
|---|-----------|---------|----------|
| 2 | No token | (none) | 401, No authentication token provided |
| 3 | Invalid token | `Authorization: Bearer invalid123` | 401, Invalid or expired token |
| 4 | Expired token | `Authorization: Bearer {expired_token}` | 401, Invalid or expired token |
| 5 | Malformed header | `Authorization: invalid` | 401, No authentication token provided |

---

### PUT /auth/password

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Change password | `{"current_password":"password123","new_password":"newpass123"}` | 200, Password changed |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 2 | Wrong current password | `{"current_password":"wrong","new_password":"newpass123"}` | 400, Current password is incorrect |
| 3 | New password too short | `{"current_password":"password123","new_password":"123"}` | 422, Password must be at least 6 characters |
| 4 | No auth token | (same body, no token) | 401, Unauthorized |

---

## 👥 Users Tests

### GET /users (Admin Only)

#### ✅ Positive Tests

| # | Test Case | Headers | Expected |
|---|-----------|---------|----------|
| 1 | List users as admin | `Authorization: Bearer {admin_token}` | 200, paginated user list |
| 2 | Paginated request | Add `?page=1&per_page=5` | 200, pagination object |

#### ❌ Negative Tests

| # | Test Case | Headers | Expected |
|---|-----------|---------|----------|
| 3 | List users as regular user | `Authorization: Bearer {user_token}` | 403, Admin access required |
| 4 | No token | (none) | 401, Unauthorized |

---

### PUT /users/{id}

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Update own profile | `{"name":"Updated Name"}` | 200, updated user |
| 2 | Admin updates any user | (admin token) `{"name":"New Name"}` | 200, success |
| 3 | Admin changes user role | `{"role":"admin"}` | 200, role updated |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 4 | Update another user's profile | (user1 tries to update user2) | 403, You can only update your own profile |
| 5 | Update with duplicate email | `{"email":"existing@example.com"}` | 409, Email already in use |
| 6 | Invalid email format | `{"email":"not-an-email"}` | 422, Invalid email format |
| 7 | Non-existent user ID | PUT /users/9999 | 404, User not found |

---

### DELETE /users/{id} (Admin Only)

#### ✅ Positive Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Admin deletes user | 200, User deleted successfully |

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 2 | Regular user tries to delete | 403, Admin access required |
| 3 | Admin deletes self | 400, Cannot delete your own account |
| 4 | Delete non-existent user | 404, User not found |

---

## 📂 Categories Tests

### GET /categories

#### ✅ Positive Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | List all categories (no auth) | 200, array with recipe_count |

---

### POST /categories (Admin Only)

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Create category | `{"name":"Desserts","description":"Sweet treats"}` | 201, created |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 2 | Missing name | `{"description":"Test"}` | 422, missing_fields: name |
| 3 | Duplicate name | `{"name":"Desserts"}` | 409, Category name already exists |
| 4 | Regular user creates | (user token) | 403, Admin access required |

---

### PUT /categories/{id} (Admin Only)

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Update non-existent | 404, Category not found |
| 2 | Duplicate name on update | 409, Category name already exists |

---

### DELETE /categories/{id} (Admin Only)

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Delete non-existent | 404, Category not found |
| 2 | Regular user deletes | 403, Admin access required |

---

## 🍳 Recipes Tests

### GET /recipes

#### ✅ Positive Tests

| # | Test Case | Query Params | Expected |
|---|-----------|--------------|----------|
| 1 | List all recipes | (none) | 200, paginated list |
| 2 | Paginated | `?page=2&per_page=5` | 200, page 2 |
| 3 | Search | `?search=chocolate` | 200, filtered results |
| 4 | Filter by category | `?category_id=1` | 200, filtered |

---

### GET /recipes/{id}

#### ✅ Positive Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Get recipe with details | 200, includes ingredients, instructions, ratings |

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 2 | Non-existent ID | 404, Recipe not found |

---

### POST /recipes

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Create minimal recipe | `{"title":"My Recipe"}` | 201, created |
| 2 | Create with all fields | (full body with ingredients, instructions) | 201, created with relations |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 3 | Missing title | `{"description":"Test"}` | 422, missing_fields: title |
| 4 | Invalid category_id | `{"title":"Test","category_id":9999}` | 422, Category not found |
| 5 | Invalid difficulty | `{"title":"Test","difficulty":"expert"}` | 200, defaults to medium |
| 6 | No auth token | (valid body, no token) | 401, Unauthorized |

---

### PUT /recipes/{id}

#### ✅ Positive Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Owner updates recipe | 200, updated |
| 2 | Admin updates any recipe | 200, updated |

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 3 | Non-owner updates | 403, You can only edit your own recipes |
| 4 | Non-existent recipe | 404, Recipe not found |

---

### DELETE /recipes/{id}

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Non-owner deletes | 403, You can only delete your own recipes |
| 2 | Non-existent recipe | 404, Recipe not found |

---

### GET /recipes/search

#### ✅ Positive Tests

| # | Test Case | Query | Expected |
|---|-----------|-------|----------|
| 1 | Search with query | `?q=cake` | 200, matching recipes |

#### ❌ Negative Tests

| # | Test Case | Query | Expected |
|---|-----------|-------|----------|
| 2 | Query too short | `?q=a` | 422, Search query must be at least 2 characters |
| 3 | No query | (none) | 422, Search query must be at least 2 characters |

---

## 🥕 Ingredients Tests

### POST /ingredients

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Create ingredient | `{"name":"Flour","unit":"g"}` | 201, created |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 2 | Missing name | `{"unit":"g"}` | 422, missing_fields: name |
| 3 | Duplicate name | `{"name":"Flour"}` | 409, Ingredient already exists |

---

## ⭐ Ratings Tests

### POST /recipes/{id}/ratings

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Rate recipe (1-5) | `{"score":5,"review":"Great!"}` | 200, rating saved |
| 2 | Update existing rating | (same endpoint, new score) | 200, rating updated |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 3 | Score out of range (0) | `{"score":0}` | 422, Score must be between 1 and 5 |
| 4 | Score out of range (6) | `{"score":6}` | 422, Score must be between 1 and 5 |
| 5 | Rate own recipe | (user rates their own) | 400, You cannot rate your own recipe |
| 6 | Rate non-existent recipe | POST /recipes/9999/ratings | 404, Recipe not found |
| 7 | Missing score | `{"review":"Nice"}` | 422, missing_fields: score |

---

## ❤️ Favorites Tests

### POST /favorites

#### ✅ Positive Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 1 | Add to favorites | `{"recipe_id":1}` | 201, added |

#### ❌ Negative Tests

| # | Test Case | Body | Expected |
|---|-----------|------|----------|
| 2 | Already favorited | `{"recipe_id":1}` (again) | 409, Recipe already in favorites |
| 3 | Non-existent recipe | `{"recipe_id":9999}` | 404, Recipe not found |
| 4 | Missing recipe_id | `{}` | 422, missing_fields: recipe_id |

---

### POST /favorites/toggle

#### ✅ Positive Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Toggle on (not favorited) | 200, `{"favorited":true}` |
| 2 | Toggle off (already favorited) | 200, `{"favorited":false}` |

---

### DELETE /favorites/{id}

#### ❌ Negative Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Delete another user's favorite | 403, You can only remove your own favorites |
| 2 | Non-existent favorite | 404, Favorite not found |

---

## 🚫 General Error Tests

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | Invalid endpoint | GET /invalid | 404, Endpoint not found |
| 2 | Method not allowed | PATCH /auth/login | 404, Endpoint not found |
| 3 | Invalid JSON body | `{invalid json` | 422 or 400 |
| 4 | Empty Authorization header | `Authorization: ` | 401, No authentication token |

---

## Test Execution Order

1. **Setup**: Register user + admin, run category/ingredient creation
2. **Auth tests**: All auth endpoints
3. **CRUD tests**: Categories → Ingredients → Recipes → Ratings → Favorites
4. **RBAC tests**: Test admin-only endpoints with user token
5. **Cleanup**: Delete test data (optional)
