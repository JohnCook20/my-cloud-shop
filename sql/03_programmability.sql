-- Views, functions and stored procedures. CREATE VIEW / FUNCTION / PROCEDURE must each be the only statement
-- in their batch, so the batches are separated by GO. If your Query editor rejects GO, run each block between
-- the GO lines one at a time (Azure Data Studio and SSMS accept GO).

CREATE OR ALTER VIEW dbo.vw_order_summary AS
SELECT o.id AS order_id, u.name AS customer, u.email, o.status, o.total, o.created_at,
       COUNT(oi.id) AS line_items, ISNULL(SUM(oi.quantity),0) AS units
FROM dbo.orders o
JOIN dbo.shopusers u ON u.id = o.user_id
LEFT JOIN dbo.order_items oi ON oi.order_id = o.id
GROUP BY o.id, u.name, u.email, o.status, o.total, o.created_at;
GO

CREATE OR ALTER VIEW dbo.vw_low_stock AS
SELECT id, name, category, stock FROM dbo.products WHERE is_active = 1 AND stock <= 5;
GO

CREATE OR ALTER FUNCTION dbo.fn_OrderTotal (@order_id INT)
RETURNS DECIMAL(10,2) AS
BEGIN
    DECLARE @t DECIMAL(10,2);
    SELECT @t = SUM(unit_price * quantity) FROM dbo.order_items WHERE order_id = @order_id;
    RETURN ISNULL(@t, 0);
END
GO

CREATE OR ALTER FUNCTION dbo.fn_UserOrders (@user_id INT)
RETURNS TABLE AS
RETURN (SELECT id, status, total, created_at FROM dbo.orders WHERE user_id = @user_id);
GO

CREATE OR ALTER PROCEDURE dbo.usp_UpdateOrderStatus
    @order_id INT, @status NVARCHAR(20), @changed_by INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY
        BEGIN TRAN;
        UPDATE dbo.orders SET status = @status, updated_at = SYSUTCDATETIME() WHERE id = @order_id;
        IF @@ROWCOUNT = 0 THROW 50001, 'Order not found', 1;
        INSERT INTO dbo.order_status_history (order_id, status, changed_by) VALUES (@order_id, @status, @changed_by);
        COMMIT;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK;
        THROW;
    END CATCH
END
GO

CREATE OR ALTER PROCEDURE dbo.usp_PurgeExpiredSessions
AS
    DELETE FROM dbo.sessions WHERE expires < SYSUTCDATETIME();
GO
