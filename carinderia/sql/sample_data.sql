INSERT INTO users (fullname, username, password_hash, role) VALUES

('miro millan', 'Miro', '$2y$10$9qftapKTBOypxXmCO1mIiuwrAAamRWTCKAtxl26KlM40IuWjlDCpi', 'admin'),
('Gene Olasiman', 'gene', '$2y$10$Az/d7krDJGKrJWxFhsU.xuildc9ErOk8aWzpHV6t8k1YIWy9oVq3i', 'staff');

INSERT INTO inventory (item_name, quantity, unit, stock_status) VALUES
('Rice', 20.00, 'kg', 'available'),
('Chicken', 50.00, 'kg', 'available'),
('Softdrinks', 3.00, 'case', 'available');


INSERT INTO menu (inventory_id, item_name, category, price, stock_quantity) VALUES
(1, 'Plain Rice', 'meal', 20.00, 100),
(2, 'Fried Chicken', 'meal', 50.00, 50),
(3, 'Softdrinks', 'drinks', 30.00, 30);

INSERT INTO orders (user_id, customer_name, total_amount, order_status) VALUES
(1, 'Bayawak', 100.00, 'pending'),
(2, 'Hook', 150.00, 'completed');

INSERT INTO order_items (order_id, menu_id, quantity, subtotal) VALUES
(1, 1, 1, 100.00),
(1, 2, 1, 150.00);

INSERT INTO transactions (order_id, payment_amount, payment_method, payment_status) VALUES
(1, 100.00, 'cash', 'pending'),
(2, 150.00, 'card', 'paid');
