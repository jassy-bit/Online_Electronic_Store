-- Select your existing ElectroDeals database before importing this file.
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS shipping_name VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS transaction_uuid VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS transaction_code VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS stock_reserved TINYINT(1) NOT NULL DEFAULT 0,
    ADD UNIQUE INDEX IF NOT EXISTS transaction_uuid (transaction_uuid);

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS discount_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00;

ALTER TABLE sales
    ADD COLUMN IF NOT EXISTS order_id INT UNSIGNED NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_sales_order_product (order_id, product_id);

ALTER TABLE users MODIFY status ENUM('active','inactive','blocked','pending','rejected') NOT NULL DEFAULT 'active';

-- Restore profiles for suppliers approved before the approval screen created profiles.
INSERT INTO suppliers (user_id, company_name, contact_person, phone, email, address)
SELECT u.id, u.name, u.name, COALESCE(u.phone, ''), u.email, u.address
FROM users u
LEFT JOIN suppliers s ON s.user_id = u.id
WHERE u.role = 'supplier' AND u.status = 'active' AND s.id IS NULL;

-- Additional categories and illustrative products for the local storefront demo.
INSERT INTO categories (name, description, status)
SELECT 'Home Appliances', 'Kitchen appliances and countertop essentials.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Home Appliances');

INSERT INTO products (supplier_id, category_id, name, brand, model_number, description, price, stock, image, status)
SELECT s.id, c.id, sample.name, 'ElectroDeals Demo', sample.model, sample.description,
       sample.price, sample.stock, sample.image, 'active'
FROM (
    SELECT 'Home Appliances' AS category, 'Kitchen Essentials Set' AS name, 'ED-DEMO-KITCHEN' AS model,
           'Sample listing with an air fryer, electric kettle and blender.' AS description,
           15999.00 AS price, 8 AS stock, 'Images/home-appliances.png' AS image
    UNION ALL
    SELECT 'Accessories', 'USB-C Travel Charging Kit', 'ED-DEMO-CHARGE',
           'Sample listing with a USB-C wall charger, braided cable and pocket power bank.',
           2999.00, 20, 'Images/charging-kit.png'
    UNION ALL
    SELECT 'Peripherals', 'Keyboard, Mouse and Webcam Set', 'ED-DEMO-DESK',
           'Sample listing with a compact keyboard, wireless mouse and webcam.',
           4499.00, 12, 'Images/peripherals.png'
    UNION ALL
    SELECT 'Smart Home', 'Smart Home Starter Set', 'ED-DEMO-SMART',
           'Sample listing with a smart speaker, smart plug and indoor camera.',
           7999.00, 10, 'Images/smart-home.png'
) sample
JOIN categories c ON c.name = sample.category AND c.status = 'active'
JOIN suppliers s ON s.id = (SELECT MIN(id) FROM suppliers WHERE status = 'active')
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.model_number = sample.model);

-- Use the matching image for the original sample listings. Keep supplier uploads.
UPDATE products p
JOIN (
    SELECT 'wh1000xm5' AS model, 'images/headphone.jpg' AS old_image
    UNION ALL
    SELECT 'wh1000xm5' AS model, 'images/sony-wh1000xm5.jpg' AS old_image
    UNION ALL
    SELECT 'app2' AS model, 'images/airpodspro2.jpg' AS old_image
    UNION ALL
    SELECT 'gbuds3' AS model, 'images/galaxybuds3.jpg' AS old_image
    UNION ALL
    SELECT 'lp40' AS model, 'images/lenovo-lp40.jpg' AS old_image
    UNION ALL
    SELECT 'flybuds' AS model, 'images/hifuture.jpg' AS old_image
    UNION ALL
    SELECT 'xe23' AS model, 'images/infinix-xe23.jpg' AS old_image
    UNION ALL
    SELECT 'zenbook14' AS model, 'images/zenbook14.jpg' AS old_image
    UNION ALL
    SELECT 'vivobook15' AS model, 'images/vivobook15.jpg' AS old_image
    UNION ALL
    SELECT 'rogg16' AS model, 'images/rogg16.jpg' AS old_image
    UNION ALL
    SELECT 'mbair-m3' AS model, 'images/macbookairm3.jpg' AS old_image
    UNION ALL
    SELECT 'mbpro-m4' AS model, 'images/macbookpro.jpg' AS old_image
    UNION ALL
    SELECT 'xps15' AS model, 'images/xps15.jpg' AS old_image
    UNION ALL
    SELECT 'legion5' AS model, 'images/legion5.jpg' AS old_image
    UNION ALL
    SELECT 'spectre' AS model, 'images/hpspectre.jpg' AS old_image
    UNION ALL
    SELECT 'sl7' AS model, 'images/surface7.jpg' AS old_image
    UNION ALL
    SELECT 's24u' AS model, 'images/s24ultra.jpg' AS old_image
    UNION ALL
    SELECT 'ip16pm' AS model, 'images/iphone16pm.jpg' AS old_image
    UNION ALL
    SELECT 'x14u' AS model, 'images/xiaomi14.jpg' AS old_image
    UNION ALL
    SELECT 'op13' AS model, 'images/oneplus13.jpg' AS old_image
    UNION ALL
    SELECT 'aws10' AS model, 'images/aws10.jpg' AS old_image
    UNION ALL
    SELECT 'gwultra' AS model, 'images/gwultra.jpg' AS old_image
    UNION ALL
    SELECT 'ipadairm2' AS model, 'images/ipadairm2.jpg' AS old_image
    UNION ALL
    SELECT 'tabs10' AS model, 'images/tabs10.jpg' AS old_image
    UNION ALL
    SELECT 'tabplus' AS model, 'images/tabplus.jpg' AS old_image
    UNION ALL
    SELECT 'imacm4' AS model, 'images/imacm4.jpg' AS old_image
    UNION ALL
    SELECT 'opt7010' AS model, 'images/optiplex7010.jpg' AS old_image
    UNION ALL
    SELECT 'ps5slim' AS model, 'images/ps5slim.jpg' AS old_image
    UNION ALL
    SELECT 'xboxx' AS model, 'images/xboxx.jpg' AS old_image
    UNION ALL
    SELECT 'mx-master-3s' AS model, 'images/accessories.jpg' AS old_image
    UNION ALL
    SELECT 'inspiron-15' AS model, 'images/laptop1.jpg' AS old_image
    UNION ALL
    SELECT 'rog-strix-g16' AS model, 'images/gaming1.jpg' AS old_image
    UNION ALL
    SELECT 'ideapad-5' AS model, 'images/laptop2.jpg' AS old_image
    UNION ALL
    SELECT 'galaxy-s25' AS model, 'images/mobile1.jpg' AS old_image
    UNION ALL
    SELECT 'g502-hero' AS model, 'images/accessories.jpg' AS old_image
    UNION ALL
    SELECT 'echo-dot-5' AS model, 'images/audio-2.jpg' AS old_image
    UNION ALL
    SELECT 'watch-s10' AS model, 'images/watch.jpg' AS old_image
    UNION ALL
    SELECT 'galaxy-tab-s10' AS model, 'images/mobile2.jpg' AS old_image
) matched ON matched.model = LOWER(p.model_number) AND matched.old_image = LOWER(p.image)
SET p.image = CONCAT('Images/products/', matched.model, '.jpg');

-- Allow raw lexicon totals above 99. Run php rescore_reviews.php after upgrading.
ALTER TABLE reviews MODIFY sentiment_score DECIMAL(10,4) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS password_resets (
    user_id INT UNSIGNED PRIMARY KEY,
    code_hash CHAR(64) UNIQUE,
    issued TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX IF NOT EXISTS idx_views_customer_date_product ON product_views(customer_id, viewed_at, product_id);
CREATE INDEX IF NOT EXISTS idx_orders_status_date ON orders(status, created_at);

CREATE TABLE IF NOT EXISTS order_returns (
    order_id INT UNSIGNED PRIMARY KEY,
    reason VARCHAR(600) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('requested','approved','rejected','received','refunded') NOT NULL DEFAULT 'requested',
    decision_note VARCHAR(500) DEFAULT NULL,
    refund_reference VARCHAR(120) UNIQUE,
    restocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- Give each request its own key and keep previous full-order requests.
SET @return_upgrade = IF(EXISTS(SELECT 1 FROM information_schema.columns
 WHERE table_schema=DATABASE() AND table_name='order_returns' AND column_name='id'),
 'SELECT 1', 'ALTER TABLE order_returns ADD INDEX idx_return_order(order_id), DROP PRIMARY KEY, ADD id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY FIRST, ADD request_key CHAR(32) UNIQUE');
PREPARE upgrade_returns FROM @return_upgrade;
EXECUTE upgrade_returns;
DEALLOCATE PREPARE upgrade_returns;

CREATE TABLE IF NOT EXISTS return_items (
    return_id INT UNSIGNED NOT NULL,
    order_item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (return_id, order_item_id),
    FOREIGN KEY (return_id) REFERENCES order_returns(id),
    FOREIGN KEY (order_item_id) REFERENCES order_items(id)
) ENGINE=InnoDB;

INSERT INTO return_items(return_id, order_item_id, quantity)
SELECT r.id, i.id, i.quantity FROM order_returns r JOIN order_items i ON i.order_id=r.order_id
WHERE r.request_key IS NULL AND NOT EXISTS (SELECT 1 FROM return_items t WHERE t.return_id=r.id);
