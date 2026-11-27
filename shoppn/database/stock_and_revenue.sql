-- Stock management + back-in-stock emails.
-- Run once in phpMyAdmin on the shop database.
--
-- products.product_qty already exists (checkout already reduces it).
-- stock_threshold: the admin picks the number at which an item is tagged "Out of stock".
--   An item is out of stock when product_qty <= stock_threshold,
--   and customers can buy at most (product_qty - stock_threshold) units.

ALTER TABLE products
    ADD COLUMN stock_threshold INT NOT NULL DEFAULT 0;

-- If product_qty were ever NULL, treat it as 0.
UPDATE products SET product_qty = 0 WHERE product_qty IS NULL;

-- Customers who asked to be emailed when an out-of-stock item is restocked.
CREATE TABLE IF NOT EXISTS stock_alerts (
    alert_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id   INT NOT NULL,
    customer_id  INT NULL,
    email        VARCHAR(100) NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notified_at  DATETIME NULL,
    UNIQUE KEY uniq_alert (product_id, email),
    KEY idx_pending (product_id, notified_at)
);
