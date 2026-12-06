<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;

class KioskController extends Controller
{
    /**
     * Show dining option selection screen (Dine-In vs Takeout).
     */
    public function dining(): void
    {
        if (setting('is_store_open', '1') !== '1') {
            $this->setFlash('warning', 'The canteen is currently closed. Please check operating hours.');
            $this->redirect('/');
            return;
        }

        $this->render('order/dining', [
            'title' => 'Select Dining Option',
            'currentDiningType' => $_SESSION['dining_type'] ?? null,
            'allowDineIn' => setting('allow_dine_in', '1') === '1',
            'allowTakeout' => setting('allow_takeout', '1') === '1',
        ]);
    }

    /**
     * Persist selected dining option in session and redirect to kiosk.
     */
    public function setDining(): void
    {
        $this->validateCsrf();

        if (setting('is_store_open', '1') !== '1') {
            $this->setFlash('warning', 'The canteen is currently closed.');
            $this->redirect('/');
            return;
        }

        $diningType = trim((string) ($_POST['dining_type'] ?? ''));
        $allowed = [];
        if (setting('allow_dine_in', '1') === '1') {
            $allowed[] = Order::DINING_DINE_IN;
        }
        if (setting('allow_takeout', '1') === '1') {
            $allowed[] = Order::DINING_TAKEOUT;
        }

        if (!in_array($diningType, $allowed, true)) {
            $this->setFlash('error', 'Selected dining option is currently unavailable.');
            $this->redirect('/order/dining');
            return;
        }

        $_SESSION['dining_type'] = $diningType;
        $this->redirect('/kiosk');
    }

    /**
     * Exit the kiosk and discard any items in the current tray.
     */
    public function exitKiosk(): void
    {
        $this->validateCsrf();

        unset($_SESSION['cart'], $_SESSION['dining_type']);
        $this->redirect('/');
    }

    /**
     * Reset kiosk session after inactivity timeout.
     */
    public function reset(): void
    {
        $this->validateCsrf();

        unset($_SESSION['cart'], $_SESSION['dining_type']);

        if ($this->isAjax()) {
            $this->json(['success' => true, 'redirect' => '/order/dining']);
            return;
        }

        $this->redirect('/order/dining');
    }

    /**
     * Self-Order Kiosk main menu and ordering interface.
     */
    public function index(): void
    {
        $diningType = $_SESSION['dining_type'] ?? null;
        if (!in_array($diningType, [Order::DINING_DINE_IN, Order::DINING_TAKEOUT], true)) {
            $this->redirect('/order/dining');
            return;
        }

        $categories = Category::allMenuCategories();
        $products = Product::allMenuProducts();
        $addonsByCategory = Category::getAddonsByMenuCategory();
        $tray = self::buildTrayState();

        $this->render('kiosk/index', [
            'title' => 'Self-Order Kiosk',
            'isKiosk' => true,
            'diningType' => $diningType,
            'categories' => $categories,
            'products' => $products,
            'addonsByCategory' => $addonsByCategory,
            'prepTags' => Order::KIOSK_PREP_TAGS,
            'trayItems' => $tray['items'],
            'trayTotal' => $tray['total'],
            'trayCount' => $tray['count'],
        ]);
    }

    /**
     * Add an item (with optional add-ons and prep tags) to the kiosk tray via AJAX.
     */
    public function cartAdd(): void
    {
        $this->validateCsrf();

        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $rawAddons = $_POST['addons'] ?? [];
        $rawTags = $_POST['tags'] ?? [];

        if (!is_array($rawAddons)) {
            $rawAddons = [];
        }
        if (!is_array($rawTags)) {
            $rawTags = [];
        }

        if ($productId <= 0 || $quantity <= 0) {
            $this->json(['success' => false, 'message' => 'Invalid product or quantity.'], 400);
            return;
        }

        $product = Product::findAvailable($productId);
        if (!$product) {
            $this->json(['success' => false, 'message' => 'This dish is currently sold out or unavailable.'], 404);
            return;
        }

        // Normalize and validate customizations against category-mapped add-ons in DB
        $menuCatId = (int) ($product['category_id'] ?? 0);
        $addonsByCategory = Category::getAddonsByMenuCategory();
        $allowedAddonIds = [];
        foreach ($addonsByCategory[$menuCatId] ?? [] as $grp) {
            foreach ($grp['items'] as $it) {
                $allowedAddonIds[(int) $it['id']] = true;
            }
        }

        $validAddons = [];
        foreach ($rawAddons as $aid) {
            $aidInt = (int) $aid;
            if ($aidInt > 0 && isset($allowedAddonIds[$aidInt]) && !in_array($aidInt, $validAddons, true)) {
                $validAddons[] = $aidInt;
            }
        }
        sort($validAddons);

        $validTags = [];
        foreach ($rawTags as $tag) {
            if (is_string($tag) && in_array($tag, Order::KIOSK_PREP_TAGS, true) && !in_array($tag, $validTags, true)) {
                $validTags[] = $tag;
            }
        }
        sort($validTags);

        $cartKey = md5($productId . '|' . json_encode($validAddons) . '|' . json_encode($validTags));

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['quantity'] = min(99, (int) $_SESSION['cart'][$cartKey]['quantity'] + $quantity);
        } else {
            $_SESSION['cart'][$cartKey] = [
                'cart_key' => $cartKey,
                'product_id' => $productId,
                'quantity' => min(99, $quantity),
                'addons' => $validAddons,
                'tags' => $validTags,
            ];
        }

        $tray = self::buildTrayState();

        $this->json([
            'success' => true,
            'message' => "Added {$product['name']} to your tray.",
            'tray' => $tray['items'],
            'total' => $tray['total'],
            'count' => $tray['count'],
        ]);
    }

    /**
     * Update item quantity in kiosk tray via AJAX.
     */
    public function cartUpdate(): void
    {
        $this->validateCsrf();

        $cartKey = trim((string) ($_POST['cart_key'] ?? ''));
        $quantity = (int) ($_POST['quantity'] ?? 0);

        if ($cartKey === '' || !isset($_SESSION['cart'][$cartKey])) {
            $this->json(['success' => false, 'message' => 'Item not found in tray.'], 404);
            return;
        }

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$cartKey]);
        } else {
            $_SESSION['cart'][$cartKey]['quantity'] = min(99, $quantity);
        }

        $tray = self::buildTrayState();

        $this->json([
            'success' => true,
            'tray' => $tray['items'],
            'total' => $tray['total'],
            'count' => $tray['count'],
        ]);
    }

    /**
     * Remove an item from kiosk tray via AJAX.
     */
    public function cartRemove(): void
    {
        $this->validateCsrf();

        $cartKey = trim((string) ($_POST['cart_key'] ?? ''));
        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            unset($_SESSION['cart'][$cartKey]);
        }

        $tray = self::buildTrayState();

        $this->json([
            'success' => true,
            'tray' => $tray['items'],
            'total' => $tray['total'],
            'count' => $tray['count'],
        ]);
    }

    /**
     * Build hydrated tray state using live database prices.
     *
     * @return array{items: array, total: float, count: int}
     */
    public static function buildTrayState(): array
    {
        $rawCart = $_SESSION['cart'] ?? [];
        $items = [];
        $total = 0.0;
        $count = 0;

        foreach ($rawCart as $key => $entry) {
            $productId = (int) ($entry['product_id'] ?? $entry['id'] ?? $key);
            $quantity = (int) ($entry['quantity'] ?? 1);
            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $product = Product::findAvailable($productId);
            if (!$product) {
                unset($_SESSION['cart'][$key]);
                continue;
            }

            $addons = is_array($entry['addons'] ?? null) ? $entry['addons'] : [];
            $tags = is_array($entry['tags'] ?? null) ? $entry['tags'] : [];
            $custom = Order::resolveCustomizations(
                $addons,
                $tags,
                null,
                $product['category_id'] !== null ? (int) $product['category_id'] : null
            );

            $unitPrice = (float) $product['price'] + $custom['addons_total'];
            $subtotal = $unitPrice * $quantity;
            $total += $subtotal;
            $count += $quantity;

            $items[] = [
                'cart_key' => (string) $key,
                'product_id' => (int) $product['id'],
                'name' => $product['name'],
                'category_name' => $product['category_name'] ?? '',
                'image' => $product['image'] ?? null,
                'base_price' => (float) $product['price'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'addons' => $addons,
                'tags' => $tags,
                'item_notes' => $custom['item_notes'],
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'count' => $count,
        ];
    }
}
