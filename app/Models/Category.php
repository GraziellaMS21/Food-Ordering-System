<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Category
{
    public static function all(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('
            SELECT c.*, COUNT(p.id) AS products_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            GROUP BY c.id
            ORDER BY c.is_addon_group ASC, c.created_at DESC, c.id DESC
        ');

        return $stmt->fetchAll();
    }

    public static function allMenuCategories(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('
            SELECT c.*, COUNT(p.id) AS products_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            WHERE c.is_addon_group = 0
            GROUP BY c.id
            ORDER BY c.id ASC
        ');

        return $stmt->fetchAll();
    }

    public static function allAddonGroups(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('
            SELECT c.*, COUNT(p.id) AS products_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            WHERE c.is_addon_group = 1
            GROUP BY c.id
            ORDER BY c.name ASC
        ');

        return $stmt->fetchAll();
    }

    public static function find(int|string $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $category = $stmt->fetch();

        return $category ?: null;
    }

    public static function findByName(string $name): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
        $category = $stmt->fetch();

        return $category ?: null;
    }

    public static function create(string $name, ?string $description = null, int $isAddonGroup = 0): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO categories (name, description, is_addon_group)
            VALUES (:name, :description, :is_addon_group)
        ');
        $stmt->execute([
            'name' => trim($name),
            'description' => $description !== null ? trim($description) : null,
            'is_addon_group' => $isAddonGroup ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int|string $id, string $name, ?string $description = null, int $isAddonGroup = 0): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            UPDATE categories
            SET name = :name, description = :description, is_addon_group = :is_addon_group
            WHERE id = :id
        ');

        return $stmt->execute([
            'id' => $id,
            'name' => trim($name),
            'description' => $description !== null ? trim($description) : null,
            'is_addon_group' => $isAddonGroup ? 1 : 0,
        ]);
    }

    public static function getAddonGroupIdsForCategory(int $menuCategoryId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT addon_category_id FROM category_addon_groups WHERE menu_category_id = :id');
        $stmt->execute(['id' => $menuCategoryId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function syncAddonGroups(int $menuCategoryId, array $addonCategoryIds): void
    {
        $pdo = Database::connection();
        $del = $pdo->prepare('DELETE FROM category_addon_groups WHERE menu_category_id = :id');
        $del->execute(['id' => $menuCategoryId]);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $addonCategoryIds), fn($v) => $v > 0 && $v !== $menuCategoryId)));
        if (empty($cleanIds)) {
            return;
        }

        $ins = $pdo->prepare('INSERT IGNORE INTO category_addon_groups (menu_category_id, addon_category_id) VALUES (:menu_id, :addon_id)');
        foreach ($cleanIds as $addonId) {
            $ins->execute(['menu_id' => $menuCategoryId, 'addon_id' => $addonId]);
        }
    }

    /**
     * Return available add-on groups and items mapped to each menu category ID.
     *
     * @return array<int, array<int, array{group_id: int, group_name: string, items: array}>>
     */
    public static function getAddonsByMenuCategory(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('
            SELECT
                cag.menu_category_id,
                ac.id AS group_id,
                ac.name AS group_name,
                p.id AS product_id,
                p.name AS product_name,
                p.price AS product_price
            FROM category_addon_groups cag
            INNER JOIN categories ac ON ac.id = cag.addon_category_id AND ac.is_addon_group = 1
            INNER JOIN products p ON p.category_id = ac.id AND p.is_available = 1
            ORDER BY cag.menu_category_id ASC, ac.name ASC, p.name ASC
        ');

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $menuCatId = (int) $row['menu_category_id'];
            $groupId = (int) $row['group_id'];
            if (!isset($grouped[$menuCatId][$groupId])) {
                $grouped[$menuCatId][$groupId] = [
                    'group_id' => $groupId,
                    'group_name' => $row['group_name'],
                    'items' => [],
                ];
            }
            $grouped[$menuCatId][$groupId]['items'][] = [
                'id' => (int) $row['product_id'],
                'name' => $row['product_name'],
                'price' => (float) $row['product_price'],
            ];
        }

        $result = [];
        foreach ($grouped as $menuCatId => $groups) {
            $result[$menuCatId] = array_values($groups);
        }
        return $result;
    }

    public static function delete(int|string $id): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
