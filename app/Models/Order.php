<?php

namespace App\Models;

use App\Core\Database;
use Exception;
use PDO;

class Order
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PAID = 'paid';

    public const DINING_DINE_IN = 'dine_in';
    public const DINING_TAKEOUT = 'takeout';

    public const KIOSK_ADDONS = [
        'fried_egg' => ['label' => 'Fried Egg', 'price' => 15.00],
        'extra_rice' => ['label' => 'Extra Rice', 'price' => 15.00],
        'atchara' => ['label' => 'Atchara', 'price' => 10.00],
        'extra_gravy' => ['label' => 'Extra Gravy', 'price' => 10.00],
    ];

    public const KIOSK_PREP_TAGS = [
        'No Onions',
        'Extra Spicy',
        'Separate Sauce',
        'Less Rice',
    ];

    /**
     * Allowed manual status transitions.
     * Confirmed is reached only through payment, not via updateStatus.
     */
    public const VALID_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_PREPARING, self::STATUS_CANCELLED],
        self::STATUS_PREPARING => [self::STATUS_READY],
        self::STATUS_READY => [self::STATUS_COMPLETED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
    ];

    /**
     * Customer-friendly status wording.
     */
    public const CUSTOMER_STATUS_LABELS = [
        self::STATUS_PENDING => 'Waiting for payment at the counter',
        self::STATUS_CONFIRMED => 'Payment received, order accepted',
        self::STATUS_PREPARING => 'Your order is being prepared',
        self::STATUS_READY => 'Your order is ready. Please claim it at the counter',
        self::STATUS_COMPLETED => 'Order completed. Thank you!',
        self::STATUS_CANCELLED => 'Order cancelled',
    ];

    /**
     * Authoritative server-side kiosk add-ons catalog queried from DB.
     */
    public static function getKioskAddons(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? Database::connection();
        $stmt = $pdo->query('
            SELECT p.id, p.name, p.price
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id AND c.is_addon_group = 1
            WHERE p.is_available = 1
            ORDER BY p.name ASC
        ');
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id']] = [
                'id' => (int) $row['id'],
                'label' => $row['name'],
                'price' => (float) $row['price'],
            ];
        }
        return $map;
    }

    /**
     * Generate a unique human-readable queue order number using configured prefix.
     */
    public static function generateOrderNumber(?PDO $pdo = null): string
    {
        $pdo = $pdo ?? Database::connection();
        $prefix = (string) Setting::get('order_prefix', 'MD-');
        $nextSeq = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 100 FROM orders')->fetchColumn();

        for ($i = 0; $i < 20; $i++) {
            $candidate = $prefix . str_pad((string) ($nextSeq + $i), 3, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('SELECT 1 FROM orders WHERE order_number = :num LIMIT 1');
            $stmt->execute(['num' => $candidate]);
            if (!$stmt->fetchColumn()) {
                return $candidate;
            }
        }

        return $prefix . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Generate an unpredictable tracking token and its SHA-256 hash.
     *
     * @return array{token: string, hash: string}
     */
    public static function generateTrackingToken(): array
    {
        $token = strtoupper(bin2hex(random_bytes(8))); // 16 hex characters
        $hash = hash('sha256', $token);
        return ['token' => $token, 'hash' => $hash];
    }

    /**
     * Format dining type for display.
     */
    public static function formatDiningType(?string $diningType): string
    {
        return $diningType === self::DINING_DINE_IN ? 'Dine-In' : 'Takeout / Pickup';
    }

    /**
     * Calculate validated add-on price and formatted item notes for a cart item.
     *
     * @return array{addons_total: float, addon_labels: array, prep_tags: array, item_notes: ?string}
     */
    public static function resolveCustomizations(array $addonKeys = [], array $prepTags = [], ?PDO $pdo = null, ?int $menuCategoryId = null): array
    {
        $pdo = $pdo ?? Database::connection();
        $addonsTotal = 0.0;
        $addonLabels = [];

        $numericIds = array_values(array_unique(array_filter(array_map(fn($v) => is_numeric($v) ? (int) $v : 0, $addonKeys), fn($v) => $v > 0)));
        if (!empty($numericIds)) {
            $placeholders = implode(',', array_fill(0, count($numericIds), '?'));
            if ($menuCategoryId !== null && $menuCategoryId > 0) {
                $stmt = $pdo->prepare("
                    SELECT p.id, p.name, p.price
                    FROM products p
                    INNER JOIN categories ac ON ac.id = p.category_id AND ac.is_addon_group = 1
                    INNER JOIN category_addon_groups cag ON cag.addon_category_id = ac.id AND cag.menu_category_id = ?
                    WHERE p.is_available = 1 AND p.id IN ({$placeholders})
                    ORDER BY p.name ASC
                ");
                $stmt->execute(array_merge([$menuCategoryId], $numericIds));
            } else {
                $stmt = $pdo->prepare("
                    SELECT p.id, p.name, p.price
                    FROM products p
                    INNER JOIN categories ac ON ac.id = p.category_id AND ac.is_addon_group = 1
                    WHERE p.is_available = 1 AND p.id IN ({$placeholders})
                    ORDER BY p.name ASC
                ");
                $stmt->execute($numericIds);
            }

            foreach ($stmt->fetchAll() as $row) {
                $addonsTotal += (float) $row['price'];
                $addonLabels[] = $row['name'];
            }
        }

        // Legacy string key fallback (if any)
        foreach ($addonKeys as $key) {
            if (is_string($key) && !is_numeric($key) && isset(self::KIOSK_ADDONS[$key])) {
                $addonsTotal += (float) self::KIOSK_ADDONS[$key]['price'];
                $addonLabels[] = self::KIOSK_ADDONS[$key]['label'];
            }
        }

        $validTags = [];
        foreach ($prepTags as $tag) {
            if (is_string($tag) && in_array($tag, self::KIOSK_PREP_TAGS, true) && !in_array($tag, $validTags, true)) {
                $validTags[] = $tag;
            }
        }

        $parts = [];
        if (!empty($addonLabels)) {
            $parts[] = 'Add-ons: ' . implode(', ', $addonLabels);
        }
        if (!empty($validTags)) {
            $parts[] = 'Prep: ' . implode(', ', $validTags);
        }

        return [
            'addons_total' => $addonsTotal,
            'addon_labels' => $addonLabels,
            'prep_tags' => $validTags,
            'item_notes' => !empty($parts) ? implode(' | ', $parts) : null,
        ];
    }

    /**
     * Create an order and its items in a single atomic transaction.
     *
     * @param array $orderData ['dining_type' => ..., 'notes' => ..., optional 'customer_name', 'customer_contact']
     * @param array $cartItems array of ['product_id' => int, 'quantity' => int, 'addons' => string[], 'tags' => string[]]
     * @return array{order_id: int, order_number: string, tracking_token: string, total: float}
     * @throws Exception
     */
    public static function createWithItems(array $orderData, array $cartItems): array
    {
        if (empty($cartItems)) {
            throw new Exception('Cart is empty.');
        }

        $diningType = ($orderData['dining_type'] ?? self::DINING_TAKEOUT) === self::DINING_DINE_IN
            ? self::DINING_DINE_IN
            : self::DINING_TAKEOUT;

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            // 1. Validate items and compute fresh total from database prices
            $totalAmount = 0.0;
            $validatedItems = [];

            foreach ($cartItems as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);

                if ($productId <= 0 || $quantity <= 0) {
                    throw new Exception('Invalid product or quantity in cart.');
                }

                // Query database directly for current price and availability
                $stmt = $pdo->prepare('SELECT id, category_id, name, price, is_available FROM products WHERE id = :id LIMIT 1');
                $stmt->execute(['id' => $productId]);
                $product = $stmt->fetch();

                if (!$product) {
                    throw new Exception("Product #{$productId} is no longer available.");
                }

                if ((int) $product['is_available'] !== 1) {
                    throw new Exception("Product \"{$product['name']}\" is currently sold out or unavailable.");
                }

                $custom = self::resolveCustomizations(
                    is_array($item['addons'] ?? null) ? $item['addons'] : [],
                    is_array($item['tags'] ?? null) ? $item['tags'] : [],
                    $pdo,
                    $product['category_id'] !== null ? (int) $product['category_id'] : null
                );

                $unitPrice = (float) $product['price'] + $custom['addons_total'];
                $subtotal = $unitPrice * $quantity;
                $totalAmount += $subtotal;

                $validatedItems[] = [
                    'product_id' => (int) $product['id'],
                    'product_name' => $product['name'],
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'item_notes' => $custom['item_notes'],
                ];
            }

            if (empty($validatedItems)) {
                throw new Exception('No valid items to order.');
            }

            // 2. Generate unique order number and secure tracking token
            $orderNumber = self::generateOrderNumber($pdo);
            $tokenData = self::generateTrackingToken();

            // 3. Insert order record
            $orderStmt = $pdo->prepare('
                INSERT INTO orders (
                    order_number, tracking_token_hash, dining_type, customer_name,
                    customer_contact, notes, total_amount,
                    order_status, payment_method, payment_status
                ) VALUES (
                    :order_number, :tracking_token_hash, :dining_type, :customer_name,
                    :customer_contact, :notes, :total_amount,
                    :order_status, :payment_method, :payment_status
                )
            ');

            $customerName = trim((string) ($orderData['customer_name'] ?? ''));
            $customerContact = trim((string) ($orderData['customer_contact'] ?? ''));
            $notes = trim((string) ($orderData['notes'] ?? ''));

            $orderStmt->execute([
                'order_number' => $orderNumber,
                'tracking_token_hash' => $tokenData['hash'],
                'dining_type' => $diningType,
                'customer_name' => $customerName !== '' ? $customerName : null,
                'customer_contact' => $customerContact !== '' ? $customerContact : null,
                'notes' => $notes !== '' ? $notes : null,
                'total_amount' => $totalAmount,
                'order_status' => self::STATUS_PENDING,
                'payment_method' => 'cash',
                'payment_status' => self::PAYMENT_UNPAID,
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // 4. Insert each order item
            foreach ($validatedItems as $item) {
                OrderItem::create(
                    $pdo,
                    $orderId,
                    $item['product_id'],
                    $item['product_name'],
                    $item['unit_price'],
                    $item['quantity'],
                    $item['item_notes']
                );
            }

            $pdo->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'tracking_token' => $tokenData['token'],
                'total' => $totalAmount,
            ];
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Find order by secure tracking token.
     */
    public static function findByTrackingToken(string $token): ?array
    {
        $hash = hash('sha256', trim($token));
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE tracking_token_hash = :hash LIMIT 1');
        $stmt->execute(['hash' => $hash]);
        $order = $stmt->fetch();

        return $order ?: null;
    }

    /**
     * Find order by order number.
     */
    public static function findByOrderNumber(string $orderNumber): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = :order_number LIMIT 1');
        $stmt->execute(['order_number' => trim($orderNumber)]);
        $order = $stmt->fetch();

        return $order ?: null;
    }

    /**
     * Find order by ID.
     */
    public static function find(int|string $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();

        return $order ?: null;
    }

    /**
     * Find order with its items.
     */
    public static function findWithItems(int|string $id): ?array
    {
        $order = self::find($id);
        if (!$order) {
            return null;
        }

        $order['items'] = OrderItem::getByOrderId($order['id']);
        $order['status_history'] = self::getStatusHistory($order['id']);
        return $order;
    }

    /**
     * Get all orders with optional filtering.
     */
    public static function all(?string $status = null, ?string $paymentStatus = null, ?string $search = null, string $sort = 'newest'): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT * FROM orders WHERE 1=1';
        $params = [];

        if (!empty($status)) {
            $sql .= ' AND order_status = :status';
            $params['status'] = $status;
        }

        if (!empty($paymentStatus)) {
            $sql .= ' AND payment_status = :payment_status';
            $params['payment_status'] = $paymentStatus;
        }

        if (!empty($search)) {
            $sql .= ' AND (order_number LIKE :search OR customer_name LIKE :search OR customer_contact LIKE :search)';
            $params['search'] = '%' . trim($search) . '%';
        }

        if ($sort === 'oldest') {
            $sql .= ' ORDER BY created_at ASC';
        } else {
            $sql .= ' ORDER BY created_at DESC';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Update order status with transition validation.
     */
    public static function updateStatus($id, string $newStatus, $changedBy = null, $changedByName = null, $expectedUpdatedAt = null): bool
    {
        $order = self::find($id);
        if (!$order) {
            return false;
        }

        $currentStatus = $order['order_status'];
        $paymentStatus = $order['payment_status'];

        // Check if transition is allowed
        $allowed = self::VALID_TRANSITIONS[$currentStatus] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            return false;
        }

        // Pay-first: confirmed/preparing/ready/completed require paid
        $requiresPaid = in_array($newStatus, [self::STATUS_PREPARING, self::STATUS_READY, self::STATUS_COMPLETED], true);
        if ($requiresPaid && $paymentStatus !== self::PAYMENT_PAID) {
            return false;
        }

        // Confirmed is only via payment
        if ($newStatus === self::STATUS_CONFIRMED) {
            return false;
        }

        $pdo = Database::connection();

        $sets = 'order_status = :status, updated_at = CURRENT_TIMESTAMP';
        $params = [
            'id' => $id,
            'status' => $newStatus,
        ];

        if ($newStatus === self::STATUS_CANCELLED && $paymentStatus === self::PAYMENT_PAID) {
            $sets .= ', needs_refund = 1';
        }

        $sql = "UPDATE orders SET {$sets} WHERE id = :id";
        if ($expectedUpdatedAt !== null) {
            $sql .= ' AND updated_at = :expected';
            $params['expected'] = $expectedUpdatedAt;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            return false;
        }

        self::logStatusHistory(
            $pdo,
            (int) $id,
            $currentStatus,
            $newStatus,
            $changedBy !== null ? (int) $changedBy : null,
            $changedByName !== null ? (string) $changedByName : null
        );

        return true;
    }

    /**
     * Record cash payment (transactional).
     */
    public static function markPaid($id, $cashReceived = null, $receivedBy = null, $receivedByName = null, $expectedUpdatedAt = null): bool
    {
        $order = self::find($id);
        if (!$order) {
            return false;
        }

        // Block duplicate payment
        if ($order['payment_status'] === self::PAYMENT_PAID) {
            return false;
        }

        // Block payment on cancelled order
        if ($order['order_status'] === self::STATUS_CANCELLED) {
            return false;
        }

        $total = (float) $order['total_amount'];
        if ($cashReceived === null) {
            $cashReceived = $total;
        }
        $cashReceived = (float) $cashReceived;

        if ($cashReceived < $total) {
            return false;
        }

        $change = $cashReceived - $total;

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $currentStatus = $order['order_status'];
            $newOrderStatus = ($currentStatus === self::STATUS_PENDING) ? self::STATUS_CONFIRMED : $currentStatus;

            $sets = 'payment_status = :payment_status, cash_received = :cash_received, change_given = :change_given, paid_at = NOW(), received_by = :received_by, order_status = :order_status, updated_at = CURRENT_TIMESTAMP';
            $params = [
                'payment_status' => self::PAYMENT_PAID,
                'cash_received' => $cashReceived,
                'change_given' => $change,
                'received_by' => $receivedBy !== null ? (int) $receivedBy : null,
                'order_status' => $newOrderStatus,
                'id' => $id,
            ];

            $sql = "UPDATE orders SET {$sets} WHERE id = :id";
            if ($expectedUpdatedAt !== null) {
                $sql .= ' AND updated_at = :expected';
                $params['expected'] = $expectedUpdatedAt;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }

            // Log status history if moved to confirmed
            if ($currentStatus === self::STATUS_PENDING && $newOrderStatus === self::STATUS_CONFIRMED) {
                self::logStatusHistory(
                    $pdo,
                    (int) $id,
                    $currentStatus,
                    $newOrderStatus,
                    $receivedBy !== null ? (int) $receivedBy : null,
                    $receivedByName !== null ? (string) $receivedByName : null
                );
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            @file_put_contents(dirname(__DIR__, 2) . '/storage/logs/payment.log', date('c') . ' ' . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }

    /**
     * Alias for markPaid.
     */
    public static function recordPayment($id, $cashReceived = null, $receivedBy = null, $receivedByName = null, $expectedUpdatedAt = null): bool
    {
        return self::markPaid($id, $cashReceived, $receivedBy, $receivedByName, $expectedUpdatedAt);
    }

    /**
     * Get status history for an order.
     */
    public static function delete(int|string $id): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM orders WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public static function getStatusHistory(int|string $orderId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM order_status_history WHERE order_id = :id ORDER BY created_at ASC, id ASC');
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }

    /**
     * Log a status change.
     */
    protected static function logStatusHistory(PDO $pdo, int $orderId, ?string $prev, string $new, ?int $changedBy, ?string $changedByName): void
    {
        $stmt = $pdo->prepare('
            INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, changed_by_name)
            VALUES (:order_id, :previous_status, :new_status, :changed_by, :changed_by_name)
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'previous_status' => $prev,
            'new_status' => $new,
            'changed_by' => $changedBy,
            'changed_by_name' => $changedByName,
        ]);
    }

    /**
     * Summary statistics for the admin dashboard.
     */
    public static function getDashboardStats(): array
    {
        $pdo = Database::connection();

        $stats = [
            'pending' => 0,
            'preparing' => 0,
            'ready' => 0,
            'completed_today' => 0,
            'revenue_today' => 0.0,
            'total_orders_today' => 0,
        ];

        // Counts by status
        $stmt = $pdo->query('
            SELECT order_status, COUNT(*) as count
            FROM orders
            GROUP BY order_status
        ');
        foreach ($stmt->fetchAll() as $row) {
            if ($row['order_status'] === self::STATUS_PENDING) {
                $stats['pending'] = (int) $row['count'];
            } elseif ($row['order_status'] === self::STATUS_PREPARING) {
                $stats['preparing'] = (int) $row['count'];
            } elseif ($row['order_status'] === self::STATUS_READY) {
                $stats['ready'] = (int) $row['count'];
            }
        }

        // Today's cash collected and completed orders
        $stmtToday = $pdo->query('
            SELECT
                COUNT(*) as total_orders,
                SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END) as revenue,
                SUM(CASE WHEN order_status = "completed" THEN 1 ELSE 0 END) as completed
            FROM orders
            WHERE DATE(created_at) = CURDATE()
        ');
        $todayData = $stmtToday->fetch();
        if ($todayData) {
            $stats['total_orders_today'] = (int) ($todayData['total_orders'] ?? 0);
            $stats['revenue_today'] = (float) ($todayData['revenue'] ?? 0.0);
            $stats['completed_today'] = (int) ($todayData['completed'] ?? 0);
        }

        return $stats;
    }
}
