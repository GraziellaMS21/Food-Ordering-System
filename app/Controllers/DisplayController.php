<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class DisplayController extends Controller
{
    /**
     * Public "Now Serving / Order Status" Counter Monitor.
     */
    public function index(): void
    {
        $board = self::fetchBoardOrders();

        $this->render('display/index', [
            'title' => 'Now Serving Monitor',
            'isKiosk' => true,
            'preparingOrders' => $board['preparing'],
            'readyOrders' => $board['ready'],
        ]);
    }

    /**
     * Public read-only JSON polling endpoint (exposes only order_number, dining_type, order_status).
     */
    public function poll(): void
    {
        $board = self::fetchBoardOrders();

        $this->json([
            'preparing' => $board['preparing'],
            'ready' => $board['ready'],
            'server_time' => date('h:i:s A'),
        ]);
    }

    /**
     * @return array{preparing: array, ready: array}
     */
    private static function fetchBoardOrders(): array
    {
        $pdo = Database::connection();

        $prepStmt = $pdo->query("
            SELECT order_number, dining_type, order_status
            FROM orders
            WHERE order_status IN ('confirmed', 'preparing')
            ORDER BY updated_at ASC, id ASC
            LIMIT 24
        ");

        $readyStmt = $pdo->query("
            SELECT order_number, dining_type, order_status
            FROM orders
            WHERE order_status = 'ready'
            ORDER BY updated_at DESC, id DESC
            LIMIT 24
        ");

        return [
            'preparing' => $prepStmt->fetchAll(),
            'ready' => $readyStmt->fetchAll(),
        ];
    }
}
