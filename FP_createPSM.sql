DROP TRIGGER IF EXISTS trg_before_product_update;
DROP TRIGGER IF EXISTS trg_before_product_delete;
DROP PROCEDURE IF EXISTS create_employee;
DROP PROCEDURE IF EXISTS insert_category;
DROP PROCEDURE IF EXISTS insert_product;
DROP PROCEDURE IF EXISTS update_product_price;
DROP PROCEDURE IF EXISTS checkout;

DELIMITER //

CREATE PROCEDURE create_employee(IN p_id INT, IN p_username VARCHAR(50), IN p_email VARCHAR(100))
    INSERT INTO employee (id, username, email, password_hash) VALUES (p_id, p_username, p_email, '');
//

CREATE PROCEDURE insert_category(IN p_name VARCHAR(50), IN p_description TEXT)
    INSERT INTO category (name, description) VALUES (p_name, p_description);
//

CREATE PROCEDURE insert_product(
    IN p_id INT, IN p_name VARCHAR(100), IN p_description TEXT,
    IN p_price DECIMAL(8,2), IN p_category VARCHAR(50),
    IN p_threshold INT, IN p_on_hand INT, IN p_employee_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;

    INSERT INTO product (id, name, description, price, discontinued, category_name)
    VALUES (p_id, p_name, p_description, p_price, FALSE, p_category);

    INSERT INTO stock (id, restock_threshold, on_hand)
    VALUES (p_id, p_threshold, p_on_hand);

    INSERT INTO product_history (product_id, action, employee_id, changed_at, new_price, new_stock)
    VALUES (p_id, 'INSERT', p_employee_id, NOW(), p_price, p_on_hand);

    COMMIT;
END //

CREATE PROCEDURE update_product_price(IN p_product_id INT, IN p_new_price DECIMAL(8,2), IN p_employee_id INT)
BEGIN
    DECLARE v_old_price DECIMAL(8,2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;

    SELECT price INTO v_old_price FROM product WHERE id = p_product_id FOR UPDATE;

    IF v_old_price IS NOT NULL AND v_old_price <> p_new_price THEN
        UPDATE product SET price = p_new_price WHERE id = p_product_id;

        INSERT INTO product_history (product_id, action, employee_id, changed_at, old_price, new_price)
        VALUES (p_product_id, 'UPDATE', p_employee_id, NOW(), v_old_price, p_new_price);
    END IF;

    COMMIT;
END //

CREATE PROCEDURE checkout(IN p_customer_id INT, OUT p_order_id INT, OUT p_out_of_stock_product INT)
checkout_block: BEGIN
    DECLARE v_total_cost DECIMAL(8,2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; SET p_order_id = NULL; RESIGNAL; END;

    SET p_order_id = NULL;
    SET p_out_of_stock_product = NULL;

    START TRANSACTION;

    -- Lock rows and catch any discontinued or out-of-stock item
    SELECT c.product_id INTO p_out_of_stock_product
    FROM cart_item c
    JOIN product p ON c.product_id = p.id
    JOIN stock s ON c.product_id = s.id
    WHERE c.customer_id = p_customer_id
      AND (p.discontinued = TRUE OR s.on_hand < c.quantity)
    LIMIT 1
    FOR UPDATE;

    IF p_out_of_stock_product IS NOT NULL THEN
        ROLLBACK;
        LEAVE checkout_block;
    END IF;

    -- Calculate total cost (and fail if cart is empty)
    SELECT SUM(p.price * c.quantity) INTO v_total_cost
    FROM cart_item c
    JOIN product p ON c.product_id = p.id
    WHERE c.customer_id = p_customer_id;

    IF v_total_cost IS NULL OR v_total_cost <= 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot checkout: Cart is empty.';
    END IF;

    -- Create order, copy line items, log history, deduct stock, clear cart
    INSERT INTO orders (customer_id, status, cost) VALUES (p_customer_id, 'PROCESSING', v_total_cost);
    SET p_order_id = LAST_INSERT_ID();

    INSERT INTO order_item (product_id, order_id, purchase_price, quantity)
    SELECT c.product_id, p_order_id, p.price, c.quantity
    FROM cart_item c JOIN product p ON c.product_id = p.id
    WHERE c.customer_id = p_customer_id;

    INSERT INTO product_history (product_id, action, customer_id, order_id, changed_at, old_stock, new_stock)
    SELECT c.product_id, 'UPDATE', p_customer_id, p_order_id, NOW(), s.on_hand, s.on_hand - c.quantity
    FROM cart_item c JOIN stock s ON c.product_id = s.id
    WHERE c.customer_id = p_customer_id;

    UPDATE stock s JOIN cart_item c ON s.id = c.product_id
    SET s.on_hand = s.on_hand - c.quantity
    WHERE c.customer_id = p_customer_id;

    DELETE FROM cart_item WHERE customer_id = p_customer_id;

    COMMIT;
END //

CREATE TRIGGER trg_before_product_update BEFORE UPDATE ON product FOR EACH ROW
BEGIN
    IF OLD.id <> NEW.id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product ID cannot be modified.';
    END IF;
END //

CREATE TRIGGER trg_before_product_delete BEFORE DELETE ON product FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Products cannot be deleted; mark discontinued = TRUE instead.';
//

DELIMITER ;