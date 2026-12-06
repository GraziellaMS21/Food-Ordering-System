<?php

namespace App\Models;

use App\Core\Database;
use Exception;

class Setting
{
    public const DEFAULTS = [
        'store_name' => 'Meal & Deal',
        'store_tagline' => 'Food Hub Canteen',
        'pickup_location' => 'Main Food Hub Counter',
        'operating_hours' => '8:00 AM – 6:00 PM',
        'receipt_footer' => 'Present this queue number at the counter to pay cash.',
        'is_store_open' => '1',
        'order_prefix' => 'MD-',
        'allow_dine_in' => '1',
        'allow_takeout' => '1',
        'kiosk_idle_seconds' => '45',
        'unclaimed_alert_minutes' => '20',
    ];

    private static ?array $cache = null;

    /**
     * Load all settings as an associative array [key => value].
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $merged = self::DEFAULTS;
        try {
            $pdo = Database::connection();
            $stmt = $pdo->query('SELECT setting_key, setting_value FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                $merged[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            // Fallback gracefully to DEFAULTS if settings table is not yet migrated
        }

        self::$cache = $merged;
        return self::$cache;
    }

    /**
     * Get a single setting value with fallback default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Persist multiple settings atomically via PDO transaction.
     *
     * @param array<string, mixed> $pairs
     */
    public static function setMany(array $pairs): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('
                INSERT INTO settings (setting_key, setting_value)
                VALUES (:setting_key, :setting_value)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ');

            foreach ($pairs as $key => $value) {
                $stmt->execute([
                    'setting_key' => (string) $key,
                    'setting_value' => $value !== null ? (string) $value : null,
                ]);
            }

            $pdo->commit();
            self::clearCache();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }
}
