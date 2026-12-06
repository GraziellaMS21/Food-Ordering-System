<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Middleware\AuthMiddleware;
use App\Models\Setting;
use App\Models\Staff;

class StaffSettingsController extends Controller
{
    /**
     * Display the System Settings page.
     */
    public function index(): void
    {
        AuthMiddleware::check();

        $this->render('staff/settings/index', [
            'title' => 'System Settings',
            'settings' => Setting::all(),
        ], 'layouts/admin');
    }

    /**
     * Save updated system settings.
     */
    public function update(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $storeName = trim((string) ($_POST['store_name'] ?? ''));
        $storeTagline = trim((string) ($_POST['store_tagline'] ?? ''));
        $pickupLocation = trim((string) ($_POST['pickup_location'] ?? ''));
        $operatingHours = trim((string) ($_POST['operating_hours'] ?? ''));
        $receiptFooter = trim((string) ($_POST['receipt_footer'] ?? ''));

        $orderPrefix = strtoupper(trim((string) ($_POST['order_prefix'] ?? 'MD-')));
        $orderPrefix = preg_replace('/[^A-Z0-9-]/', '', $orderPrefix) ?: 'MD-';
        if (!str_ends_with($orderPrefix, '-')) {
            $orderPrefix .= '-';
        }

        $isStoreOpen = !empty($_POST['is_store_open']) ? '1' : '0';
        $allowDineIn = !empty($_POST['allow_dine_in']) ? '1' : '0';
        $allowTakeout = !empty($_POST['allow_takeout']) ? '1' : '0';

        if ($allowDineIn === '0' && $allowTakeout === '0') {
            $this->setFlash('error', 'At least one dining option (Dine-In or Takeout) must remain enabled.');
            $this->redirect('/staff/settings');
            return;
        }

        $idleSeconds = max(15, min(300, (int) ($_POST['kiosk_idle_seconds'] ?? 45)));
        $unclaimedMinutes = max(5, min(180, (int) ($_POST['unclaimed_alert_minutes'] ?? 20)));

        Setting::setMany([
            'store_name' => $storeName !== '' ? $storeName : Setting::DEFAULTS['store_name'],
            'store_tagline' => $storeTagline !== '' ? $storeTagline : Setting::DEFAULTS['store_tagline'],
            'pickup_location' => $pickupLocation !== '' ? $pickupLocation : Setting::DEFAULTS['pickup_location'],
            'operating_hours' => $operatingHours !== '' ? $operatingHours : Setting::DEFAULTS['operating_hours'],
            'receipt_footer' => $receiptFooter !== '' ? $receiptFooter : Setting::DEFAULTS['receipt_footer'],
            'is_store_open' => $isStoreOpen,
            'order_prefix' => $orderPrefix,
            'allow_dine_in' => $allowDineIn,
            'allow_takeout' => $allowTakeout,
            'kiosk_idle_seconds' => (string) $idleSeconds,
            'unclaimed_alert_minutes' => (string) $unclaimedMinutes,
        ]);

        $this->setFlash('success', 'System settings updated successfully.');
        $this->redirect('/staff/settings');
    }

    /**
     * Update current staff user's password using password_verify & password_hash.
     */
    public function updatePassword(): void
    {
        AuthMiddleware::check();
        $this->validateCsrf();

        $user = auth_user();
        $staffId = (int) ($user['id'] ?? 0);
        $staff = Staff::find($staffId);

        if (!$staff) {
            $this->setFlash('error', 'Staff account not found.');
            $this->redirect('/staff/settings');
            return;
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) $staff['password'])) {
            $this->setFlash('error', 'Current password is incorrect.');
            $this->redirect('/staff/settings');
            return;
        }

        if (strlen($next) < 6) {
            $this->setFlash('error', 'New password must be at least 6 characters.');
            $this->redirect('/staff/settings');
            return;
        }

        if ($next !== $confirm) {
            $this->setFlash('error', 'New password and confirmation do not match.');
            $this->redirect('/staff/settings');
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE staff SET password = :password WHERE id = :id');
        $stmt->execute([
            'password' => password_hash($next, PASSWORD_DEFAULT),
            'id' => $staffId,
        ]);

        $this->setFlash('success', 'Your staff password has been updated.');
        $this->redirect('/staff/settings');
    }
}
