-- Handy queries (run one at a time). Good material for report and video screenshots.

-- Users (password column shows the bcrypt hash, never plain text)
SELECT TOP (1000) id, name, email, password, user_role, mfa_enabled, failed_logins, locked_until, created_at FROM dbo.shopusers;

-- Make a user an admin
-- UPDATE dbo.shopusers SET user_role = 'admin' WHERE email = 'you@example.com';

-- Catalogue and low stock
SELECT id, name, category, price, stock, is_active FROM dbo.products ORDER BY name;
SELECT * FROM dbo.vw_low_stock;

-- Orders, items, payments (masked), tracking history
SELECT * FROM dbo.vw_order_summary ORDER BY order_id DESC;
SELECT * FROM dbo.order_items ORDER BY id DESC;
SELECT order_id, method, status, masked_ref, reference, amount FROM dbo.payments ORDER BY id DESC;
SELECT * FROM dbo.order_status_history ORDER BY id DESC;
SELECT dbo.fn_OrderTotal(1) AS order_1_total;
SELECT * FROM dbo.fn_UserOrders(1);

-- Change an order's status the same way the admin page does
-- EXEC dbo.usp_UpdateOrderStatus @order_id = 1, @status = 'Shipped', @changed_by = 1;

-- Wishlists and carts
SELECT u.email, p.name FROM dbo.wishlist w JOIN dbo.shopusers u ON u.id = w.user_id JOIN dbo.products p ON p.id = w.product_id;
SELECT u.email, p.name, c.quantity FROM dbo.cart_items c JOIN dbo.shopusers u ON u.id = c.user_id JOIN dbo.products p ON p.id = c.product_id;

-- Sales analysis
SELECT CAST(created_at AS DATE) AS day, COUNT(*) AS orders, SUM(total) AS revenue
FROM dbo.orders WHERE status <> 'Cancelled' GROUP BY CAST(created_at AS DATE) ORDER BY day DESC;
SELECT TOP 10 product_name, SUM(quantity) AS units_sold, SUM(quantity * unit_price) AS revenue
FROM dbo.order_items GROUP BY product_name ORDER BY units_sold DESC;

-- Security evidence: audit log (logins, failed logins, lockouts, MFA, orders, admin actions)
SELECT TOP 100 * FROM dbo.audit_log ORDER BY id DESC;
SELECT action, COUNT(*) AS times FROM dbo.audit_log GROUP BY action ORDER BY times DESC;

-- Scaling evidence: active sessions stored centrally in SQL
SELECT COUNT(*) AS active_sessions FROM dbo.sessions WHERE expires > SYSUTCDATETIME();
-- EXEC dbo.usp_PurgeExpiredSessions;

-- GDPR right to erasure for one customer (orders are kept for accounting but detached from personal data in real systems;
-- here the user's cart, wishlist and sessions are removed and the account row is anonymised)
-- UPDATE dbo.shopusers SET name = 'Deleted user', email = CONCAT('deleted-', id, '@invalid'), password = '!', mfa_secret = NULL, mfa_enabled = 0 WHERE id = 1;
-- DELETE FROM dbo.cart_items WHERE user_id = 1;  DELETE FROM dbo.wishlist WHERE user_id = 1;
