<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Order;
use App\Models\OrderItem;

class OrderController extends Controller
{
    /**
     * Show the queue ticket and live status for a placed order.
     */
    public function ticket(string $token): void
    {
        $token = trim($token);
        if ($token === '') {
            $this->redirect('/track');
            return;
        }

        $order = Order::findByTrackingToken($token);
        if (!$order) {
            $this->setFlash('error', 'Order ticket not found or tracking token is invalid.');
            $this->redirect('/track');
            return;
        }

        $items = OrderItem::getByOrderId($order['id']);

        $this->render('order/ticket', [
            'title' => 'Queue Ticket ' . $order['order_number'],
            'order' => $order,
            'items' => $items,
            'trackingToken' => $token,
        ]);
    }

    /**
     * Legacy confirmation URL redirect to the new queue ticket route.
     */
    public function confirmation(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        if ($token === '') {
            $this->redirect('/track');
            return;
        }

        $this->redirect('/order/ticket/' . urlencode($token));
    }

    /**
     * Customer order tracking by tracking token or queue order number.
     */
    public function track(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $orderNumber = trim((string) ($_GET['order_number'] ?? ''));
        $query = trim((string) ($_GET['q'] ?? ''));

        if ($query !== '' && $token === '' && $orderNumber === '') {
            if (str_starts_with(strtoupper($query), 'MD-')) {
                $orderNumber = strtoupper($query);
            } else {
                $token = $query;
            }
        }

        $order = null;
        $items = [];
        $searched = false;

        if ($token !== '') {
            $searched = true;
            $order = Order::findByTrackingToken($token);
        } elseif ($orderNumber !== '') {
            $searched = true;
            $order = Order::findByOrderNumber(strtoupper($orderNumber));
        }

        if ($order) {
            $items = OrderItem::getByOrderId($order['id']);
        } elseif ($searched && empty($_SESSION['flash']['error'])) {
            $this->setFlash('error', 'No order found matching that Queue Number or Tracking Token.');
        }

        $this->render('orders/track', [
            'title' => 'Track Your Order',
            'order' => $order,
            'items' => $items,
            'token' => $token,
            'orderNumber' => $orderNumber,
            'searched' => $searched,
        ]);
    }
}
