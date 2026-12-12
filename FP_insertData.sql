insert into employee (id, username, email, password_hash) values
(385, 'asmith', 'asmith@email.com', 'p53Asghj97Il0p'),
(529, 'lprice', 'lprice@email.com', 'b5ef479dea5835a5cbd205d35a650d4d2a0ffc3fbd26a40519086d128f97b255');

insert into category (name, description) values
('cpus',   'Central Processing Units'),
('gpus',   'Graphical Processing Units'),
('memory', 'DIMM RAM Sticks'),
('psus',   '2000W to 300W Power Supplies for PCs');

insert into product (id, name, description, price, discontinued, category_name) values
(100, 'AMD Ryzen 5 7600',                     'Ryzen 5 7000 series CPU',  200.00,  false, 'cpus'),
(101, 'AMD Ryzen 7 9800x3d',                  'Ryzen 7 9000 series CPU',  550.00,  false, 'cpus'),
(205, 'AMD Radeon RX 9070 XT',                'Radeon 9000 series GPU',   1200.00, false, 'gpus'),
(210, 'AMD Radeon RX 7900 XTX',               'Radeon 7000 series GPU',   2000.00, false, 'gpus'),
(324, 'CORSAIR VENGEANCE RGB 16GB',           'DDR5 DIMM',                500.00,  true,  'memory'),
(313, 'G.SKILL Trident Z Royal Series 16GB',  'DDR4 DIMM',                1199.99, false, 'memory'),
(302, 'Crucial 16GB',                         'DDR3 DIMM',                200.00,  true,  'memory'),
(421, 'Thermaltake Smart 700W',               '500W-1000W PSU',           250.00,  false, 'psus'),
(438, 'Thermaltake Toughpower GF3 Snow 1200W','1000W-2000W PSU',          300.00,  false, 'psus'),
(503, 'HP ATX 240W',                          '100W-500W PSU',            50.00,   false, 'psus');

insert into stock (id, restock_threshold, on_hand) values
(100, 5,  2),
(101, 5,  2),
(205, 2,  3),
(210, 2,  5),
(324, 10, 0),
(313, 10, 10),
(302, 10, 0),
(421, 5,  8),
(438, 5,  5),
(503, 5,  4);

insert into customer (id, username, password_hash, first_name, last_name, email, ship_address) values
(173892,  'abi628',        '46198c5cb957ca8467067f8ee919ac40403b93d356ca3e33c7566dd90e8449fa', 'Abigail', 'Schnider', 'abigirl628@email.com',  '483 Lakeshore Dr'),
(3829,    'braingames',    'f1761d4eed7a14306800787b7f7898e33d501b28258e7f540924a8c56d1847b8', 'Brian',   'Games',    'braingames@email.com',  '808 Trappers Ln'),
(1893294, 'butterfly2938', '60171b339401f4577eaa8aea326af5741c7bcc35e0700afc1cd8ae607f40144f', 'Mariposa','Sanchez',  'marisanchez@email.com', '2110 Lucille Ave');

insert into orders (id, ordered_at, customer_id, status, cost) values
(1,  '2025-12-04', 173892,  'DELIVERED',  2000.00),
(2,  '2026-06-29', 3829,    'DELIVERED',  200.00),
(3,  '2026-07-01', 173892,  'DELIVERED',  550.00),
(4,  '2026-10-03', 3829,    'DELIVERED',  1100.00),
(5,  '2026-10-06', 3829,    'DELIVERED',  400.00),
(6,  '2026-10-30', 1893294, 'CANCELLED',  1050.00),
(7,  '2026-11-01', 1893294, 'SHIPPED',    250.00),
(8,  '2026-11-02', 3829,    'SHIPPED',    250.00),
(9,  '2026-11-04', 1893294, 'PROCESSING', 1000.00),
(10, '2026-11-04', 173892,  'PROCESSING', 50.00);

-- employee rows
insert into product_history
  (product_id, action, employee_id, customer_id, order_id, changed_at, old_price, new_price, old_stock, new_stock) values
(324, 'UPDATE', 385, null, null, '2023-02-20', 120.00, 300.00, null, null),
(324, 'UPDATE', 529, null, null, '2024-11-04', 300.00, 500.00, null, null),
(438, 'UPDATE', 385, null, null, '2025-11-20', null,   null,   1,    5),
(438, 'UPDATE', 529, null, null, '2025-11-21', 400.00, 300.00, null, null),
(313, 'UPDATE', 385, null, null, '2026-01-02', 300.00, 1199.99, null, null);

-- customer rows
insert into product_history
  (product_id, action, employee_id, customer_id, order_id, changed_at, old_price, new_price, old_stock, new_stock) values
(210, 'UPDATE', null, 173892,  1,  '2025-12-04', null, null, 6,  5),
(100, 'UPDATE', null, 3829,    2,  '2026-06-29', null, null, 5,  4),
(101, 'UPDATE', null, 173892,  3,  '2026-07-01', null, null, 5,  4),
(101, 'UPDATE', null, 3829,    4,  '2026-10-03', null, null, 4,  2),
(100, 'UPDATE', null, 3829,    5,  '2026-10-06', null, null, 4,  2),
(421, 'UPDATE', null, 1893294, 6,  '2026-10-30', null, null, 10, 8),
(101, 'UPDATE', null, 1893294, 6,  '2026-10-30', null, null, 2,  1),
(421, 'UPDATE', null, 1893294, 6,  '2026-10-30', null, null, 8,  10),
(101, 'UPDATE', null, 1893294, 6,  '2026-10-30', null, null, 1,  2),
(421, 'UPDATE', null, 1893294, 7,  '2026-11-01', null, null, 10, 9),
(421, 'UPDATE', null, 3829,    8,  '2026-11-02', null, null, 9,  8),
(324, 'UPDATE', null, 1893294, 9,  '2026-11-04', null, null, 2,  0),
(503, 'UPDATE', null, 173892,  10, '2026-11-04', null, null, 5,  4);

insert into order_item (product_id, order_id, purchase_price, quantity) values
(210, 1,  2000.00, 1),
(100, 2,  200.00,  1),
(101, 3,  550.00,  1),
(101, 4,  550.00,  2),
(100, 5,  200.00,  2),
(421, 6,  250.00,  2),
(101, 6,  550.00,  1),
(421, 7,  250.00,  1),
(421, 8,  250.00,  1),
(324, 9,  500.00,  2),
(503, 10, 50.00,   1);

insert into cart_item (customer_id, product_id, quantity) values
(173892, 100, 1),
(173892, 210, 2),
(3829,   313, 1);