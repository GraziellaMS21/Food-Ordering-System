-- Migration: Self-Order Kiosk & Zero-Contact-Info Checkout
-- Run against existing `food_ordering_system` database

USE food_ordering_system;

ALTER TABLE orders
    MODIFY COLUMN customer_name VARCHAR(100) NULL DEFAULT NULL,
    MODIFY COLUMN customer_contact VARCHAR(30) NULL DEFAULT NULL,
    ADD COLUMN dining_type ENUM('dine_in', 'takeout') NOT NULL DEFAULT 'takeout' AFTER tracking_token_hash;

ALTER TABLE order_items
    ADD COLUMN item_notes TEXT NULL AFTER quantity;
