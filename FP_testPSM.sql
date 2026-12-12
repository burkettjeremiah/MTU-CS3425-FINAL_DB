SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE cart_item;
TRUNCATE TABLE order_item;
TRUNCATE TABLE product_history;
TRUNCATE TABLE orders;
TRUNCATE TABLE product_image;
TRUNCATE TABLE stock;
TRUNCATE TABLE product;
TRUNCATE TABLE category;
TRUNCATE TABLE employee;
TRUNCATE TABLE customer;
SET FOREIGN_KEY_CHECKS = 1;

-- Employee, Category & Product creation
CALL create_employee(901, 'alice_mgr', 'alice.mgr@email.com');
CALL insert_category('storage', 'NVMe SSDs and Hard Drives');
CALL insert_product(901, 'Samsung 990 PRO 2TB', 'PCIe Gen4 NVMe', 169.99, 'storage', 5, 20, 901);
CALL insert_product(902, 'WD Black 1TB', 'NVMe SSD', 50.00, 'storage', 3, 10, 901);

SELECT * FROM product;
SELECT * FROM stock;
SELECT * FROM product_history;

-- Price update
CALL update_product_price(901, 149.99, 901);
SELECT * FROM product_history WHERE product_id = 901;

-- Valid Checkout
INSERT INTO customer (id, username, password_hash, first_name, last_name, email, ship_address)
VALUES (900001, 'testbuyer', 'hash123', 'Test', 'Buyer', 'testbuyer@email.com', '742 Evergreen Terrace');

INSERT INTO cart_item (customer_id, product_id, quantity) VALUES (900001, 901, 2), (900001, 902, 1);

SELECT * FROM cart_item; -- Before checkout (2 rows)

CALL checkout(900001, @order_id, @oos_id);

SELECT @order_id AS order_id, @oos_id AS out_of_stock_product;
SELECT * FROM orders;
SELECT * FROM order_item;
SELECT * FROM stock;
SELECT * FROM product_history where customer_id = 900001 ORDER BY id;
SELECT * FROM cart_item; -- After checkout (0 rows)

-- Out-of-Stock Rollback
INSERT INTO cart_item (customer_id, product_id, quantity) VALUES (900001, 901, 1), (900001, 902, 999);
CALL checkout(900001, @order_id, @oos_id);

SELECT @order_id AS order_id, @oos_id AS out_of_stock_product; -- Expect NULL and 902
SELECT * FROM stock; -- Unchanged (18 and 9)
DELETE FROM cart_item;

-- Triggers (Expecting SQLSTATE 45000 errors)
UPDATE product SET id = 9999 WHERE id = 901;
DELETE FROM product WHERE id = 901;