<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Order;
use App\Models\Product;
use Exception;

class CheckoutController extends Controller
{
    /**
     * Show the zero-contact-info checkout review page.
     */
    public function index(): void
    {
        $diningType = $_SESSION['dining_type'] ?? null;
        if (!in_array($diningType, [Order::DINING_DINE_IN, Order::DINING_TAKEOUT], true)) {
            $this->redirect('/order/dining');
            return;
        }

        $rawCart = $_SESSION['cart'] ?? [];
        if (empty($rawCart)) {
            $this->setFlash('warning', 'Your tray is empty. Please add at least one dish first.');
            $this->redirect('/kiosk');
            return;
        }

        $cartItems = [];
        $total = 0.0;
        $hasUnavailable = false;

        foreach ($rawCart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? $item['id'] ?? $key);
            $product = Product::find($productId);
            if (!$product || (int) $product['is_available'] !== 1) {
                unset($_SESSION['cart'][$key]);
                $hasUnavailable = true;
                continue;
            }

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $addons = is_array($item['addons'] ?? null) ? $item['addons'] : [];
            $tags = is_array($item['tags'] ?? null) ? $item['tags'] : [];
            $custom = Order::resolveCustomizations(
                $addons,
                $tags,
                null,
                $product['category_id'] !== null ? (int) $product['category_id'] : null
            );

            $unitPrice = (float) $product['price'] + $custom['addons_total'];
            $subtotal = $unitPrice * $quantity;
            $total += $subtotal;

            $cartItems[] = [
                'cart_key' => (string) $key,
                'id' => (int) $product['id'],
                'name' => $product['name'],
                'category_name' => $product['category_name'] ?? '',
                'price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'item_notes' => $custom['item_notes'],
            ];
        }

        if ($hasUnavailable) {
            $this->setFlash('warning', 'Some unavailable items were removed from your tray. Please review your order.');
            if (empty($cartItems)) {
                $this->redirect('/kiosk');
                return;
            }
        }

        if (empty($cartItems)) {
            $this->setFlash('error', 'No available items in your tray to checkout.');
            $this->redirect('/kiosk');
            return;
        }

        $this->render('checkout/index', [
            'title' => 'Review & Checkout',
            'cartItems' => $cartItems,
            'total' => $total,
            'diningType' => $diningType,
        ]);
    }

    /**
     * Validate CSRF, recalculate prices server-side in a DB transaction, and place order.
     */
    public function store(): void
    {
        $this->validateCsrf();

        $diningType = $_SESSION['dining_type'] ?? null;
        if (!in_array($diningType, [Order::DINING_DINE_IN, Order::DINING_TAKEOUT], true)) {
            $this->redirect('/order/dining');
            return;
        }

        $rawCart = $_SESSION['cart'] ?? [];
        if (empty($rawCart)) {
            $this->setFlash('error', 'Your tray is empty.');
            $this->redirect('/kiosk');
            return;
        }

        $notes = trim((string) ($_POST['notes'] ?? ''));

        $productIds = [];
        foreach ($rawCart as $key => $item) {
            $pid = (int) ($item['product_id'] ?? $item['id'] ?? $key);
            if ($pid > 0) {
                $productIds[] = $pid;
            }
        }
        $productIds = array_values(array_unique($productIds));

        if (empty($productIds)) {
            unset($_SESSION['cart']);
            $this->setFlash('error', 'Your tray is empty.');
            $this->redirect('/kiosk');
            return;
        }

        // Re-verify stock availability in DB right before creating order
        $pdo = Database::connection();
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $pdo->prepare("SELECT id, name, price, is_available FROM products WHERE id IN ({$placeholders})");
        $stmt->execute($productIds);
        $dbProducts = [];
        foreach ($stmt->fetchAll() as $row) {
            $dbProducts[(int) $row['id']] = $row;
        }

        $soldOutNames = [];
        foreach ($rawCart as $key => $item) {
            $pid = (int) ($item['product_id'] ?? $item['id'] ?? $key);
            $prod = $dbProducts[$pid] ?? null;
            if (!$prod || (int) $prod['is_available'] !== 1) {
                $soldOutNames[] = $prod ? $prod['name'] : "Item #{$pid}";
                unset($_SESSION['cart'][$key]);
            }
        }

        if (!empty($soldOutNames)) {
            $soldOutList = implode(', ', array_unique($soldOutNames));
            $this->setFlash('warning', "Sorry! The following item(s) just sold out and were removed from your tray: {$soldOutList}.");
            $this->redirect('/kiosk');
            return;
        }

        $cartItems = [];
        foreach ($_SESSION['cart'] as $key => $item) {
            $cartItems[] = [
                'product_id' => (int) ($item['product_id'] ?? $item['id'] ?? $key),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'addons' => is_array($item['addons'] ?? null) ? $item['addons'] : [],
                'tags' => is_array($item['tags'] ?? null) ? $item['tags'] : [],
            ];
        }

        try {
            $result = Order::createWithItems([
                'dining_type' => $diningType,
                'notes' => $notes,
            ], $cartItems);

            unset($_SESSION['cart'], $_SESSION['dining_type']);

            $this->redirect('/order/ticket/' . urlencode($result['tracking_token']));
        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to place order: ' . $e->getMessage());
            $this->redirect('/checkout');
        }
    }
}
