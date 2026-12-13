USE food_ordering_system;

-- Initial Staff Accounts (Password for admin: admin123, for staff: staff123)
INSERT INTO staff (name, username, password, role, is_active) VALUES
('System Administrator', 'admin', '$2y$12$aMIqVgQYkRuMP1mCsANQQe.Qvjq.qgJFqJIcD5Q6Uayy9UFVaYrPy', 'admin', 1),
('Canteen Cashier', 'staff', '$2y$12$0tKTzP/zjWY98fT3NzDx1erE9MwltBzaBt5UrUdHgc2WA9xWyuwnC', 'staff', 1)
ON DUPLICATE KEY UPDATE
    name=VALUES(name),
    password=VALUES(password),
    role=VALUES(role),
    is_active=VALUES(is_active);

INSERT INTO categories (name, description, is_addon_group) VALUES
('Rice Meals', 'Rice meals and silog meals', 0),
('Viands', 'Home-cooked dishes and ulam', 0),
('Snacks', 'Light meals and merienda', 0),
('Drinks', 'Cold and hot beverages', 0),
('Meal Add-Ons', 'Rice upgrades, eggs, and side sauces', 1),
('Drink Add-Ons', 'Sinkers and beverage extras', 1)
ON DUPLICATE KEY UPDATE description=VALUES(description), is_addon_group=VALUES(is_addon_group);

INSERT INTO products
    (id, category_id, name, description, price, is_available)
VALUES
(1, 1, 'Chicken Adobo Meal', 'Adobo served with rice', 65.00, 1),
(2, 1, 'Pork Sisig Meal', 'Sisig served with rice', 75.00, 1),
(3, 2, 'Pork Adobo', 'Classic Filipino pork adobo', 45.00, 1),
(4, 2, 'Ginisang Gulay', 'Mixed vegetables', 30.00, 1),
(5, 3, 'Pancit Canton', 'Stir-fried noodles', 25.00, 1),
(6, 4, 'Iced Tea', 'Refreshing iced tea', 15.00, 1)
ON DUPLICATE KEY UPDATE
    category_id=VALUES(category_id),
    name=VALUES(name),
    description=VALUES(description),
    price=VALUES(price),
    is_available=VALUES(is_available);

INSERT IGNORE INTO category_addon_groups (menu_category_id, addon_category_id)
SELECT m.id, a.id FROM categories m, categories a
WHERE m.name IN ('Rice Meals', 'Viands') AND a.name = 'Meal Add-Ons';

INSERT IGNORE INTO category_addon_groups (menu_category_id, addon_category_id)
SELECT m.id, a.id FROM categories m, categories a
WHERE m.name = 'Drinks' AND a.name = 'Drink Add-Ons';

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('store_name', 'Meal & Deal'),
('store_tagline', 'Food Hub Canteen'),
('pickup_location', 'Main Food Hub Counter'),
('operating_hours', '8:00 AM – 6:00 PM'),
('receipt_footer', 'Present this queue number at the counter to pay cash.'),
('is_store_open', '1'),
('order_prefix', 'MD-'),
('allow_dine_in', '1'),
('allow_takeout', '1'),
('kiosk_idle_seconds', '45'),
('unclaimed_alert_minutes', '20');
