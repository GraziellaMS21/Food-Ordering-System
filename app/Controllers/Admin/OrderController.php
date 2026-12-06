<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\CsvExporter;
use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Models\AnalyticsModel;
use App\Models\Order;

class OrderController extends Controller
{
    /**
     * List all customer orders with filtering.
     */
    public function index(): void
    {
        AuthMiddleware::check();

        $status = !empty($_GET['status']) ? trim($_GET['status']) : null;
        $paymentStatus = !empty($_GET['payment_status']) ? trim($_GET['payment_status']) : null;
        $search = !empty($_GET['search']) ? trim($_GET['search']) : null;
        $sort = !empty($_GET['sort']) ? trim($_GET['sort']) : null;

        // Prioritize exact tracking code match: open directly
        if (!empty($search)) {
            $exact = Order::findByOrderNumber($search);
            if ($exact) {
                $this->redirect('/admin/orders/' . (int) $exact['id']);
                return;
            }
        }

        // Determine sort
        if ($sort === null) {
            $sort = 'newest';
        }

        $orders = Order::all($status, $paymentStatus, $search, $sort);

        // Attach items for thermal KOT printing
        if (!empty($orders)) {
            $orderIds = array_map(fn($o) => (int) $o['id'], $orders);
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $pdo = Database::connection();
            $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC");
            $itemStmt->execute($orderIds);
            $itemsByOrder = [];
            foreach ($itemStmt->fetchAll() as $it) {
                $itemsByOrder[(int) $it['order_id']][] = $it;
            }
            foreach ($orders as &$ord) {
                $ord['items'] = $itemsByOrder[(int) $ord['id']] ?? [];
            }
            unset($ord);
        }

        // Count badges
        $allOrders = Order::all(null, null, null, 'newest');
        $awaitingPaymentCount = count(array_filter($allOrders, function ($o) {
            return $o['payment_status'] === 'unpaid' && $o['order_status'] !== 'cancelled' && $o['order_status'] !== 'completed';
        }));
        $readyCount = count(array_filter($allOrders, function ($o) {
            return $o['order_status'] === 'ready';
        }));

        $statusCounts = [];
        foreach (['pending','confirmed','preparing','ready','completed','cancelled'] as $st) {
            $statusCounts[$st] = count(array_filter($allOrders, function ($o) use ($st) {
                return $o['order_status'] === $st;
            }));
        }

        $this->render('admin/orders/index', [
            'title' => 'Order Management',
            'orders' => $orders,
            'selectedStatus' => $status,
            'selectedPaymentStatus' => $paymentStatus,
            'search' => $search,
            'sort' => $sort,
            'awaitingPaymentCount' => $awaitingPaymentCount,
            'readyCount' => $readyCount,
            'statusCounts' => $statusCounts,
        ], 'layouts/admin');
    }

    /**
     * View detailed order breakdown.
     */
    public function show(string $id): void
    {
        AuthMiddleware::check();

        $orderId = (int) $id;
        $order = Order::findWithItems($orderId);

        if (!$order) {
            $this->setFlash('error', 'Order not found.');
            $this->redirect('/admin/orders');
            return;
        }

        $currentStatus = $order['order_status'];
        $allowedNextStatuses = Order::VALID_TRANSITIONS[$currentStatus] ?? [];
        // Remove confirmed (only via payment) and keep cancel
        $allowedNextStatuses = array_values(array_filter($allowedNextStatuses, function ($s) {
            return $s !== Order::STATUS_CONFIRMED;
        }));

        // Pay-first: if unpaid, only cancel allowed
        if ($order['payment_status'] !== Order::PAYMENT_PAID) {
            $allowedNextStatuses = array_values(array_filter($allowedNextStatuses, function ($s) {
                return $s === Order::STATUS_CANCELLED;
            }));
        }

        $this->render('admin/orders/show', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'allowedNextStatuses' => $allowedNextStatuses,
        ], 'layouts/admin');
    }

    /**
     * Update order status with transition validation.
     */
    public function updateStatus(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
        $newStatus = trim($_POST['status'] ?? '');
        $expectedUpdatedAt = $_POST['expected_updated_at'] ?? null;

        if ($orderId <= 0 || empty($newStatus)) {
            $this->setFlash('error', 'Invalid order or status.');
            $this->redirect('/admin/orders');
            return;
        }

        $user = auth_user();
        $changedBy = $user['id'] ?? null;
        if ($changedBy !== null && \App\Models\Staff::find($changedBy) === null) {
            $changedBy = null;
        }
        $changedByName = $user['name'] ?? ($user['username'] ?? null);

        $before = Order::find($orderId);
        $updated = Order::updateStatus($orderId, $newStatus, $changedBy, $changedByName, $expectedUpdatedAt);

        if ($updated) {
            $this->setFlash('success', "Order status successfully updated to \"" . ucwords(str_replace('_', ' ', $newStatus)) . "\".");
        } else {
            $after = Order::find($orderId);
            if ($expectedUpdatedAt !== null && $after && ($after['updated_at'] ?? '') !== $expectedUpdatedAt) {
                $this->setFlash('error', 'This order was updated by another staff member. Current state reloaded.');
            } elseif ($before && $before['payment_status'] !== Order::PAYMENT_PAID && in_array($newStatus, [Order::STATUS_PREPARING, Order::STATUS_READY, Order::STATUS_COMPLETED], true)) {
                $this->setFlash('error', 'Record payment first.');
            } else {
                $this->setFlash('error', 'Invalid status transition requested.');
            }
        }

        $this->redirect("/admin/orders/{$orderId}");
    }

    /**
     * Record cash payment received at counter.
     */
    public function markPaid(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
        $cashReceived = $_POST['cash_received'] ?? null;
        $expectedUpdatedAt = $_POST['expected_updated_at'] ?? null;

        if ($orderId <= 0) {
            $this->setFlash('error', 'Invalid order ID.');
            $this->redirect('/admin/orders');
            return;
        }

        $order = Order::find($orderId);
        if (!$order) {
            $this->setFlash('error', 'Order not found.');
            $this->redirect('/admin/orders');
            return;
        }

        $total = (float) $order['total_amount'];

        // Validate cash received
        if ($cashReceived === null || $cashReceived === '' || !is_numeric($cashReceived)) {
            $this->setFlash('error', 'Please enter the cash received.');
            $this->redirect("/admin/orders/{$orderId}");
            return;
        }
        $cashReceived = (float) $cashReceived;
        if ($cashReceived < $total) {
            $this->setFlash('error', 'Cash received is less than the total amount. Insufficient cash.');
            $this->redirect("/admin/orders/{$orderId}");
            return;
        }

        // Duplicate / cancelled checks
        if ($order['payment_status'] === Order::PAYMENT_PAID) {
            $this->setFlash('error', 'This order has already been paid.');
            $this->redirect("/admin/orders/{$orderId}");
            return;
        }
        if ($order['order_status'] === Order::STATUS_CANCELLED) {
            $this->setFlash('error', 'A cancelled order cannot be paid.');
            $this->redirect("/admin/orders/{$orderId}");
            return;
        }

        // Stale check
        if ($expectedUpdatedAt !== null && ($order['updated_at'] ?? '') !== $expectedUpdatedAt) {
            $this->setFlash('error', 'This order was updated by another staff member. Current state reloaded.');
            $this->redirect("/admin/orders/{$orderId}");
            return;
        }

        $user = auth_user();
        $changedBy = $user['id'] ?? null;
        if ($changedBy !== null && \App\Models\Staff::find($changedBy) === null) {
            $changedBy = null;
        }
        $changedByName = $user['name'] ?? ($user['username'] ?? null);

        $ok = Order::markPaid($orderId, $cashReceived, $changedBy, $changedByName, $expectedUpdatedAt);

        if ($ok) {
            $after = Order::find($orderId);
            $change = (float) ($after['change_given'] ?? ($cashReceived - $total));
            $this->setFlash('success', 'Payment recorded. Change: ' . format_price($change));
        } else {
            $after = Order::find($orderId);
            if ($after && $after['payment_status'] === Order::PAYMENT_PAID) {
                $this->setFlash('error', 'This order has already been paid.');
            } elseif ($after && ($after['updated_at'] ?? '') !== ($order['updated_at'] ?? '')) {
                $this->setFlash('error', 'This order was updated by another staff member. Reload and try again.');
            } else {
                $this->setFlash('error', 'Could not record payment. Please try again.');
            }
        }

        $this->redirect("/admin/orders/{$orderId}");
    }

    public function delete(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $orderId = (int) $id;
        $order = Order::find($orderId);
        if (!$order) {
            $this->setFlash('error', 'Order not found.');
            $this->redirect('/admin/orders');
            return;
        }
        if ($order['order_status'] !== Order::STATUS_CANCELLED) {
            $this->setFlash('error', 'Only cancelled orders can be deleted.');
            $this->redirect('/admin/orders');
            return;
        }
        if (!empty($order['needs_refund'])) {
            $this->setFlash('error', 'This order is flagged for refund and cannot be deleted until cleared.');
            $this->redirect('/admin/orders');
            return;
        }

        Order::delete($orderId);
        $this->setFlash('success', 'Order deleted successfully.');
        $this->redirect('/admin/orders');
    }

    /**
     * Export filtered orders & itemized ledger as CSV (CSRF-protected).
     */
    public function exportCsv(): void
    {
        AuthMiddleware::check();

        if (!verify_csrf_token((string) ($_GET['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('403 Forbidden - Invalid or expired CSRF token.');
        }

        $status = !empty($_GET['status']) ? trim((string) $_GET['status']) : null;
        $paymentStatus = !empty($_GET['payment_status']) ? trim((string) $_GET['payment_status']) : null;
        $search = !empty($_GET['search']) ? trim((string) $_GET['search']) : null;
        $startDate = AnalyticsModel::isValidDate($_GET['start_date'] ?? null) ? trim((string) $_GET['start_date']) : null;
        $endDate = AnalyticsModel::isValidDate($_GET['end_date'] ?? null) ? trim((string) $_GET['end_date']) : null;

        $pdo = Database::connection();
        $sql = '
            SELECT
                o.*,
                GROUP_CONCAT(
                    CONCAT(
                        oi.quantity, "x ", oi.product_name,
                        CASE WHEN oi.item_notes IS NOT NULL AND oi.item_notes != "" THEN CONCAT(" [", oi.item_notes, "]") ELSE "" END
                    )
                    ORDER BY oi.id ASC
                    SEPARATOR "; "
                ) AS items_summary
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            WHERE 1=1
        ';
        $params = [];

        if ($status !== null) {
            $sql .= ' AND o.order_status = :status';
            $params['status'] = $status;
        }
        if ($paymentStatus !== null) {
            $sql .= ' AND o.payment_status = :payment_status';
            $params['payment_status'] = $paymentStatus;
        }
        if ($search !== null) {
            $sql .= ' AND (o.order_number LIKE :search OR o.customer_name LIKE :search OR o.customer_contact LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($startDate !== null && $endDate !== null) {
            $sql .= ' AND DATE(o.created_at) BETWEEN :start_date AND :end_date';
            $params['start_date'] = $startDate;
            $params['end_date'] = $endDate;
        }

        $sql .= ' GROUP BY o.id ORDER BY o.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $headers = [
            'Order Number',
            'Tracking Token',
            'Dining Type',
            'Order Status',
            'Payment Status',
            'Items Ordered (Qty x Dish + Customizations)',
            'Kitchen Notes',
            'Total Amount (PHP)',
            'Created At',
            'Updated At',
        ];

        $rows = [];
        foreach ($orders as $ord) {
            $rows[] = [
                $ord['order_number'],
                !empty($ord['tracking_token_hash']) ? substr((string) $ord['tracking_token_hash'], 0, 16) : '',
                Order::formatDiningType($ord['dining_type'] ?? 'takeout'),
                ucwords(str_replace('_', ' ', (string) $ord['order_status'])),
                ucwords((string) $ord['payment_status']),
                $ord['items_summary'] ?? '',
                $ord['notes'] ?? '',
                number_format((float) $ord['total_amount'], 2, '.', ''),
                $ord['created_at'],
                $ord['updated_at'],
            ];
        }

        $filename = 'meal_deal_orders_' . date('Y-m-d') . '.csv';
        CsvExporter::download($filename, $headers, $rows);
    }

    /**
     * One-click Mark Unclaimed / Cancel order from staff queue.
     */
    public function cancel(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $orderId = (int) $id;
        $order = Order::find($orderId);
        if (!$order) {
            $this->setFlash('error', 'Order not found.');
            $this->redirect('/admin/orders');
            return;
        }

        if (!in_array($order['order_status'], [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PREPARING, Order::STATUS_READY], true)) {
            $this->setFlash('error', 'Only active orders can be marked unclaimed or cancelled.');
            $this->redirect('/admin/orders');
            return;
        }

        $user = auth_user();
        $changedBy = $user['id'] ?? null;
        if ($changedBy !== null && \App\Models\Staff::find($changedBy) === null) {
            $changedBy = null;
        }
        $changedByName = $user['name'] ?? ($user['username'] ?? null);

        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            UPDATE orders
            SET order_status = :status,
                needs_refund = CASE WHEN payment_status = "paid" THEN 1 ELSE needs_refund END,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ');
        $stmt->execute([
            'status' => Order::STATUS_CANCELLED,
            'id' => $orderId,
        ]);

        $histStmt = $pdo->prepare('
            INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, changed_by_name)
            VALUES (:order_id, :prev, :next, :by, :by_name)
        ');
        $histStmt->execute([
            'order_id' => $orderId,
            'prev' => $order['order_status'],
            'next' => Order::STATUS_CANCELLED,
            'by' => $changedBy,
            'by_name' => $changedByName,
        ]);

        $this->setFlash('success', "Order #{$order['order_number']} marked as unclaimed / cancelled.");
        $this->redirect('/admin/orders');
    }

    /**
     * Record cash payment from the Staff Orders table modal (POST /staff/orders/{id}/pay).
     */
    public function pay(string $id): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $orderId = (int) $id;
        $order = Order::find($orderId);
        if (!$order) {
            $this->setFlash('error', 'Order not found.');
            $this->redirect('/admin/orders');
            return;
        }

        $cashReceived = $_POST['cash_received'] ?? null;
        if ($cashReceived === null || $cashReceived === '' || !is_numeric($cashReceived)) {
            $this->setFlash('error', 'Please enter the cash tendered.');
            $this->redirect('/admin/orders');
            return;
        }

        $cashReceived = (float) $cashReceived;
        $total = (float) $order['total_amount'];
        if ($cashReceived < $total) {
            $this->setFlash('error', 'Cash tendered is less than total amount due.');
            $this->redirect('/admin/orders');
            return;
        }

        $user = auth_user();
        $changedBy = $user['id'] ?? null;
        if ($changedBy !== null && \App\Models\Staff::find($changedBy) === null) {
            $changedBy = null;
        }
        $changedByName = $user['name'] ?? ($user['username'] ?? null);

        $ok = Order::markPaid($orderId, $cashReceived, $changedBy, $changedByName);
        if ($ok) {
            $change = $cashReceived - $total;
            $this->setFlash('success', "Payment recorded for #{$order['order_number']}. Change due: " . format_price($change));
        } else {
            $this->setFlash('error', 'Could not record payment (order may already be paid or cancelled).');
        }

        $this->redirect('/admin/orders');
    }
}
