<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\CsvExporter;
use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Models\Category;
use App\Models\Product;

class ProductController extends Controller
{
    /**
     * List all products.
     */
    public function index(): void
    {
        AuthMiddleware::check();

        $categoryId = isset($_GET['category']) ? (int) $_GET['category'] : null;
        $categories = Category::all();
        $products = Product::all($categoryId);

        $this->render('admin/products/index', [
            'title' => 'Product Management',
            'products' => $products,
            'categories' => $categories,
            'selectedCategoryId' => $categoryId,
        ], 'layouts/admin');
    }

    /**
     * Show form to create a new product.
     */
    public function create(): void
    {
        AuthMiddleware::check();

        $categories = Category::all();

        $this->render('admin/products/create', [
            'title' => 'Add Menu Product',
            'categories' => $categories,
        ], 'layouts/admin');
    }

    /**
     * Store a new product.
     */
    public function store(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $price = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (empty($name)) {
            $this->setFlash('error', 'Product name is required.');
            $this->redirect('/admin/products/create');
            return;
        }

        if ($price === false || $price < 0) {
            $this->setFlash('error', 'Valid, non-negative price is required.');
            $this->redirect('/admin/products/create');
            return;
        }

        $imagePath = $this->handleImageUpload();

        Product::create([
            'category_id' => $categoryId,
            'name' => $name,
            'description' => !empty($description) ? $description : null,
            'price' => $price,
            'image' => $imagePath,
            'is_available' => $isAvailable,
        ]);

        $this->setFlash('success', "Product \"{$name}\" created successfully.");
        $this->redirect('/admin/products');
    }

    /**
     * Show edit form for a product.
     */
    public function edit(string $id): void
    {
        AuthMiddleware::check();

        $product = Product::find((int) $id);
        if (!$product) {
            $this->setFlash('error', 'Product not found.');
            $this->redirect('/admin/products');
            return;
        }

        $categories = Category::all();

        $this->render('admin/products/edit', [
            'title' => 'Edit ' . $product['name'],
            'product' => $product,
            'categories' => $categories,
        ], 'layouts/admin');
    }

    /**
     * Update an existing product.
     */
    public function update(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $productId = (int) $id;
        $product = Product::find($productId);

        if (!$product) {
            $this->setFlash('error', 'Product not found.');
            $this->redirect('/admin/products');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $price = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (empty($name)) {
            $this->setFlash('error', 'Product name is required.');
            $this->redirect("/admin/products/{$productId}/edit");
            return;
        }

        if ($price === false || $price < 0) {
            $this->setFlash('error', 'Valid, non-negative price is required.');
            $this->redirect("/admin/products/{$productId}/edit");
            return;
        }

        $newImage = $this->handleImageUpload();
        $imagePath = $newImage !== null ? $newImage : $product['image'];

        // Option to clear image
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            $imagePath = null;
        }

        Product::update($productId, [
            'category_id' => $categoryId,
            'name' => $name,
            'description' => !empty($description) ? $description : null,
            'price' => $price,
            'image' => $imagePath,
            'is_available' => $isAvailable,
        ]);

        $this->setFlash('success', "Product \"{$name}\" updated successfully.");
        $this->redirect('/admin/products');
    }

    /**
     * Delete a product.
     */
    public function delete(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $productId = (int) $id;
        $product = Product::find($productId);

        if ($product) {
            Product::delete($productId);
            $this->setFlash('success', "Product \"{$product['name']}\" deleted.");
        }

        $this->redirect('/admin/products');
    }

    /**
     * Helper to safely process image uploads.
     */
    private function handleImageUpload(): ?string
    {
        if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            // Check if text image URL was provided
            $textUrl = trim($_POST['image_url'] ?? '');
            return !empty($textUrl) ? $textUrl : null;
        }

        $file = $_FILES['image'];
        $maxSize = 2 * 1024 * 1024; // 2MB limit

        if ($file['size'] > $maxSize) {
            return null;
        }

        $allowedMimes = [
            'image/jpeg' => '.jpg',
            'image/png'  => '.png',
            'image/webp' => '.webp',
            'image/gif'  => '.gif',
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!isset($allowedMimes[$mime])) {
            return null;
        }

        $ext = $allowedMimes[$mime];
        $filename = 'prod_' . bin2hex(random_bytes(8)) . $ext;
        $destinationDir = dirname(__DIR__, 2) . '/public/assets/images/uploads/';
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }
        $destination = $destinationDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return '/assets/images/uploads/' . $filename;
        }

        return null;
    }

    /**
     * Export products catalog with lifetime units sold as CSV (CSRF-protected).
     */
    public function exportCsv(): void
    {
        AuthMiddleware::check();

        if (!verify_csrf_token((string) ($_GET['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('403 Forbidden - Invalid or expired CSRF token.');
        }

        $categoryId = !empty($_GET['category_id']) ? (int) $_GET['category_id'] : (!empty($_GET['category']) ? (int) $_GET['category'] : null);
        $availability = isset($_GET['availability']) && $_GET['availability'] !== '' ? trim((string) $_GET['availability']) : null;

        $pdo = Database::connection();
        $sql = '
            SELECT
                p.id,
                p.name,
                COALESCE(c.name, "Uncategorized") AS category_name,
                p.description,
                p.price,
                p.is_available,
                COALESCE(SUM(CASE WHEN o.order_status != "cancelled" THEN oi.quantity ELSE 0 END), 0) AS total_units_sold,
                p.created_at
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id
            WHERE 1=1
        ';
        $params = [];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($availability === '1' || $availability === '0') {
            $sql .= ' AND p.is_available = :avail';
            $params['avail'] = (int) $availability;
        }

        $sql .= ' GROUP BY p.id, p.name, c.name, p.description, p.price, p.is_available, p.created_at ORDER BY p.id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        $headers = [
            'Product ID',
            'Dish Name',
            'Category',
            'Description',
            'Price (PHP)',
            'Availability Status',
            'Total Units Sold',
            'Created At',
        ];

        $rows = [];
        foreach ($products as $prod) {
            $rows[] = [
                (int) $prod['id'],
                $prod['name'],
                $prod['category_name'],
                $prod['description'] ?? '',
                number_format((float) $prod['price'], 2, '.', ''),
                ((int) $prod['is_available'] === 1) ? 'Available' : 'Unavailable',
                (int) $prod['total_units_sold'],
                $prod['created_at'],
            ];
        }

        $filename = 'meal_deal_products_catalog_' . date('Y-m-d') . '.csv';
        CsvExporter::download($filename, $headers, $rows);
    }

    /**
     * 1-click toggle for product availability (Available / Sold Out).
     */
    public function toggleAvailability(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $productId = (int) $id;
        $product = Product::find($productId);

        if (!$product) {
            $this->setFlash('error', 'Product not found.');
            $this->redirect('/admin/products');
            return;
        }

        Product::toggleAvailability($productId);
        $updated = Product::find($productId);
        $stateLabel = ((int) ($updated['is_available'] ?? 0) === 1) ? 'Available' : 'Sold Out';

        $this->setFlash('success', "\"{$product['name']}\" marked as {$stateLabel}.");
        $this->redirect('/admin/products');
    }
}
