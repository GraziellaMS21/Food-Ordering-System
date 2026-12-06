<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\CsvExporter;
use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Models\Category;

class CategoryController extends Controller
{
    /**
     * List all categories and display the category creation form.
     */
    public function index(): void
    {
        AuthMiddleware::check();

        $categories = Category::all();

        $this->render('admin/categories/index', [
            'title' => 'Category Management',
            'categories' => $categories,
        ], 'layouts/admin');
    }

    public function create(): void
    {
        AuthMiddleware::check();

        $this->render('admin/categories/create', [
            'title' => 'Add Menu Category',
            'addonGroups' => Category::allAddonGroups(),
        ], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        AuthMiddleware::check();

        $category = Category::find((int) $id);
        if (!$category) {
            $this->setFlash('error', 'Category not found.');
            $this->redirect('/admin/categories');
            return;
        }

        $this->render('admin/categories/edit', [
            'title' => 'Edit ' . $category['name'],
            'category' => $category,
            'addonGroups' => Category::allAddonGroups(),
            'selectedAddonGroupIds' => Category::getAddonGroupIdsForCategory((int) $category['id']),
        ], 'layouts/admin');
    }

    /**
     * Store a new category.
     */
    public function store(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $isAddonGroup = !empty($_POST['is_addon_group']) ? 1 : 0;
        $addonGroupIds = is_array($_POST['addon_group_ids'] ?? null) ? $_POST['addon_group_ids'] : [];

        if (empty($name)) {
            $this->setFlash('error', 'Category name is required.');
            $this->redirect('/admin/categories/create');
            return;
        }

        $existing = Category::findByName($name);
        if ($existing) {
            $this->setFlash('error', 'A category with this name already exists.');
            $this->redirect('/admin/categories/create');
            return;
        }

        $newId = Category::create($name, !empty($description) ? $description : null, $isAddonGroup);
        if ($isAddonGroup === 0) {
            Category::syncAddonGroups($newId, $addonGroupIds);
        }

        $this->setFlash('success', "Category \"{$name}\" created successfully.");
        $this->redirect('/admin/categories');
    }

    public function update(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if (!$category) {
            $this->setFlash('error', 'Category not found.');
            $this->redirect('/admin/categories');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $isAddonGroup = !empty($_POST['is_addon_group']) ? 1 : 0;
        $addonGroupIds = is_array($_POST['addon_group_ids'] ?? null) ? $_POST['addon_group_ids'] : [];

        if (empty($name)) {
            $this->setFlash('error', 'Category name is required.');
            $this->redirect("/admin/categories/{$categoryId}/edit");
            return;
        }

        $existing = Category::findByName($name);
        if ($existing && (int)$existing['id'] !== $categoryId) {
            $this->setFlash('error', 'A category with this name already exists.');
            $this->redirect("/admin/categories/{$categoryId}/edit");
            return;
        }

        Category::update($categoryId, $name, !empty($description) ? $description : null, $isAddonGroup);
        Category::syncAddonGroups($categoryId, $isAddonGroup === 0 ? $addonGroupIds : []);

        $this->setFlash('success', "Category \"{$name}\" updated successfully.");
        $this->redirect('/admin/categories');
    }

    public function delete(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if (!$category) {
            $this->setFlash('error', 'Category not found.');
            $this->redirect('/admin/categories');
            return;
        }

        // Prevent deleting categories with products
        $pdo = \App\Core\Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute(['id' => $categoryId]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            $this->setFlash('error', 'Cannot delete a category that still has products.');
            $this->redirect('/admin/categories');
            return;
        }

        Category::delete($categoryId);

        $this->setFlash('success', "Category \"{$category['name']}\" deleted successfully.");
        $this->redirect('/admin/categories');
    }

    /**
     * Export categories summary as CSV (CSRF-protected).
     */
    public function exportCsv(): void
    {
        AuthMiddleware::check();

        if (!verify_csrf_token((string) ($_GET['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('403 Forbidden - Invalid or expired CSRF token.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->query('
            SELECT
                c.id,
                c.name,
                c.description,
                COUNT(p.id) AS total_products,
                SUM(CASE WHEN p.is_available = 1 THEN 1 ELSE 0 END) AS available_products,
                c.created_at
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            GROUP BY c.id, c.name, c.description, c.created_at
            ORDER BY c.id ASC
        ');
        $categories = $stmt->fetchAll();

        $headers = [
            'Category ID',
            'Category Name',
            'Description',
            'Total Products',
            'Available Products',
            'Created At',
        ];

        $rows = [];
        foreach ($categories as $cat) {
            $rows[] = [
                (int) $cat['id'],
                $cat['name'],
                $cat['description'] ?? '',
                (int) $cat['total_products'],
                (int) ($cat['available_products'] ?? 0),
                $cat['created_at'],
            ];
        }

        $filename = 'meal_deal_categories_' . date('Y-m-d') . '.csv';
        CsvExporter::download($filename, $headers, $rows);
    }
}
