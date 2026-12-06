<?php

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\KioskController;
use App\Controllers\CheckoutController;
use App\Controllers\MenuController;
use App\Controllers\CartController;
use App\Controllers\OrderController;
use App\Controllers\AuthController;
use App\Controllers\DisplayController;
use App\Controllers\StaffAnalyticsController;
use App\Controllers\StaffSettingsController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\OrderController as AdminOrderController;

/** @var Router $router */

// Customer pages & Self-Order Kiosk flow
$router->get('/', [HomeController::class, 'index']);
$router->get('/order/dining', [KioskController::class, 'dining']);
$router->post('/order/dining', [KioskController::class, 'setDining']);
$router->get('/kiosk', [KioskController::class, 'index']);
$router->post('/kiosk/exit', [KioskController::class, 'exitKiosk']);
$router->post('/kiosk/reset', [KioskController::class, 'reset']);
$router->post('/kiosk/cart/add', [KioskController::class, 'cartAdd']);
$router->post('/kiosk/cart/update', [KioskController::class, 'cartUpdate']);
$router->post('/kiosk/cart/remove', [KioskController::class, 'cartRemove']);

// Public "Now Serving / Order Status" Counter Monitor
$router->get('/display', [DisplayController::class, 'index']);
$router->get('/display/poll', [DisplayController::class, 'poll']);

// Zero-contact-info checkout & queue ticket
$router->get('/checkout', [CheckoutController::class, 'index']);
$router->post('/checkout', [CheckoutController::class, 'store']);
$router->post('/orders', [CheckoutController::class, 'store']);
$router->get('/order/ticket/{token}', [OrderController::class, 'ticket']);
$router->get('/orders/confirmation', [OrderController::class, 'confirmation']);
$router->get('/track', [OrderController::class, 'track']);
$router->get('/orders/track', [OrderController::class, 'track']);

// Legacy menu & cart routes
$router->get('/menu', [MenuController::class, 'index']);
$router->get('/menu/{id}', [MenuController::class, 'show']);
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

// Staff authentication
$router->get('/staff/login', [AuthController::class, 'showLogin']);
$router->post('/staff/login', [AuthController::class, 'login']);
$router->get('/staff/register', [AuthController::class, 'showRegister']);
$router->post('/staff/register', [AuthController::class, 'register']);
$router->post('/staff/logout', [AuthController::class, 'logout']);

// Admin dashboard & Staff analytics
$router->get('/admin', [DashboardController::class, 'index']);
$router->get('/staff/analytics', [StaffAnalyticsController::class, 'index']);
$router->get('/staff/analytics/export', [StaffAnalyticsController::class, 'exportCsv']);
$router->get('/staff/analytics/z-reading', [StaffAnalyticsController::class, 'zReading']);
$router->get('/staff/orders/export', [AdminOrderController::class, 'exportCsv']);
$router->post('/staff/orders/{id}/cancel', [AdminOrderController::class, 'cancel']);
$router->post('/staff/orders/{id}/pay', [AdminOrderController::class, 'pay']);
$router->get('/staff/products/export', [ProductController::class, 'exportCsv']);
$router->post('/staff/products/{id}/toggle-availability', [ProductController::class, 'toggleAvailability']);
$router->get('/staff/categories/export', [CategoryController::class, 'exportCsv']);
$router->get('/staff/settings', [StaffSettingsController::class, 'index']);
$router->post('/staff/settings', [StaffSettingsController::class, 'update']);
$router->post('/staff/settings/password', [StaffSettingsController::class, 'updatePassword']);

// Admin product management
$router->get('/admin/products', [ProductController::class, 'index']);
$router->get('/admin/products/create', [ProductController::class, 'create']);
$router->post('/admin/products/store', [ProductController::class, 'store']);
$router->get('/admin/products/{id}/edit', [ProductController::class, 'edit']);
$router->post('/admin/products/{id}/update', [ProductController::class, 'update']);
$router->post('/admin/products/{id}/delete', [ProductController::class, 'delete']);

// Admin category management
$router->get('/admin/categories', [CategoryController::class, 'index']);
$router->get('/admin/categories/create', [CategoryController::class, 'create']);
$router->get('/admin/categories/{id}/edit', [CategoryController::class, 'edit']);
$router->post('/admin/categories/store', [CategoryController::class, 'store']);
$router->post('/admin/categories/{id}/update', [CategoryController::class, 'update']);
$router->post('/admin/categories/{id}/delete', [CategoryController::class, 'delete']);
$router->post('/admin/categories/{id}/update', [CategoryController::class, 'update']);
$router->post('/admin/categories/{id}/delete', [CategoryController::class, 'delete']);

// Admin order management
$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{id}', [AdminOrderController::class, 'show']);
$router->post('/admin/orders/status', [AdminOrderController::class, 'updateStatus']);
$router->post('/admin/orders/payment', [AdminOrderController::class, 'markPaid']);
$router->post('/admin/orders/{id}/delete', [AdminOrderController::class, 'delete']);
