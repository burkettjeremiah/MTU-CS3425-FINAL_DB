-- a) Historic prices for a given product
SELECT 
    ph.product_id,
    p.name AS product_name,
    ph.action,
    ph.old_price,
    ph.new_price,
    ph.changed_at,
    e.username AS changed_by_employee
FROM product_history ph
JOIN product p ON ph.product_id = p.id
LEFT JOIN employee e ON ph.employee_id = e.id
WHERE ph.product_id = 313
  AND ph.new_price IS NOT NULL
  AND (ph.old_price IS NULL OR ph.old_price <> ph.new_price)
ORDER BY ph.changed_at ASC, ph.id ASC;


-- b) Highest and lowest price within a given period ('2024-01-01' to '2026-12-31')
--    Combines current product prices with any recorded historical prices
--    (both new_price and old_price) inside the window
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    MIN(prices.price) AS lowest_price,
    MAX(prices.price) AS highest_price
FROM product p
JOIN (
    -- Current price on the product table
    SELECT id AS product_id, price
    FROM product

    UNION ALL

    -- Any new price set during the period
    SELECT product_id, new_price AS price
    FROM product_history
    WHERE new_price IS NOT NULL
      AND changed_at BETWEEN '2024-01-01 00:00:00' AND '2026-12-31 23:59:59'

    UNION ALL

    -- Any price active right before an update during the period
    SELECT product_id, old_price AS price
    FROM product_history
    WHERE old_price IS NOT NULL
      AND changed_at BETWEEN '2024-01-01 00:00:00' AND '2026-12-31 23:59:59'
) prices ON p.id = prices.product_id
GROUP BY p.id, p.name
ORDER BY p.id ASC;


-- c) Quantities sold for each product within a specified time frame (Excludes CANCELLED orders)
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    SUM(oi.quantity) AS total_quantity_sold
FROM orders o
JOIN order_item oi ON o.id = oi.order_id
JOIN product p ON oi.product_id = p.id
WHERE o.status <> 'CANCELLED'
  AND o.ordered_at BETWEEN '2026-01-01 00:00:00' AND '2026-12-31 23:59:59'
GROUP BY p.id, p.name
ORDER BY total_quantity_sold DESC, p.id ASC;


-- d) Products below restocking threshold and quantity needed
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    p.category_name,
    s.on_hand,
    s.restock_threshold,
    (s.restock_threshold - s.on_hand) AS quantity_needed
FROM product p
JOIN stock s ON p.id = s.id
WHERE s.on_hand < s.restock_threshold
  AND p.discontinued = FALSE
ORDER BY quantity_needed DESC, p.id ASC;