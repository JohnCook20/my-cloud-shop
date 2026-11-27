-- CloudCart schema for Azure SQL. Safe to re-run (every statement checks first).
-- Run in the portal Query editor, Azure Data Studio or SSMS against myDatabase.
-- If a statement fails with "Invalid column name", run the file again or run section by section.

-- ===== 1. Extend the existing shopusers table =====
IF COL_LENGTH('dbo.shopusers','user_role') IS NULL
    ALTER TABLE dbo.shopusers ADD user_role NVARCHAR(20) NOT NULL CONSTRAINT DF_shopusers_role DEFAULT 'customer';
IF COL_LENGTH('dbo.shopusers','mfa_secret') IS NULL
    ALTER TABLE dbo.shopusers ADD mfa_secret NVARCHAR(64) NULL;
IF COL_LENGTH('dbo.shopusers','mfa_enabled') IS NULL
    ALTER TABLE dbo.shopusers ADD mfa_enabled BIT NOT NULL CONSTRAINT DF_shopusers_mfa DEFAULT 0;
IF COL_LENGTH('dbo.shopusers','failed_logins') IS NULL
    ALTER TABLE dbo.shopusers ADD failed_logins INT NOT NULL CONSTRAINT DF_shopusers_failed DEFAULT 0;
IF COL_LENGTH('dbo.shopusers','locked_until') IS NULL
    ALTER TABLE dbo.shopusers ADD locked_until DATETIME2 NULL;
IF COL_LENGTH('dbo.shopusers','oauth_provider') IS NULL
    ALTER TABLE dbo.shopusers ADD oauth_provider NVARCHAR(30) NULL;

-- created_at should default to now (existing column is nullable)
IF NOT EXISTS (SELECT 1 FROM sys.default_constraints
               WHERE parent_object_id = OBJECT_ID('dbo.shopusers')
                 AND parent_column_id = COLUMNPROPERTY(OBJECT_ID('dbo.shopusers'),'created_at','ColumnId'))
    ALTER TABLE dbo.shopusers ADD CONSTRAINT DF_shopusers_created DEFAULT SYSUTCDATETIME() FOR created_at;

-- unique email (email must be a bounded length to be indexed; if you have duplicate test rows, delete them first)
IF (SELECT max_length FROM sys.columns WHERE object_id = OBJECT_ID('dbo.shopusers') AND name = 'email') <> 510
    ALTER TABLE dbo.shopusers ALTER COLUMN email NVARCHAR(255) NOT NULL;
IF NOT EXISTS (SELECT 1 FROM sys.key_constraints WHERE name = 'UQ_shopusers_email')
    ALTER TABLE dbo.shopusers ADD CONSTRAINT UQ_shopusers_email UNIQUE (email);

-- ===== 2. Catalogue =====
IF OBJECT_ID('dbo.products','U') IS NULL
CREATE TABLE dbo.products (
    id          INT IDENTITY(1,1) CONSTRAINT PK_products PRIMARY KEY,
    name        NVARCHAR(150)  NOT NULL,
    description NVARCHAR(1000) NULL,
    price       DECIMAL(10,2)  NOT NULL CONSTRAINT CK_products_price CHECK (price >= 0),
    stock       INT            NOT NULL CONSTRAINT DF_products_stock DEFAULT 0 CONSTRAINT CK_products_stock CHECK (stock >= 0),
    category    NVARCHAR(60)   NULL,
    image_url   NVARCHAR(400)  NULL,
    is_active   BIT            NOT NULL CONSTRAINT DF_products_active DEFAULT 1,
    created_at  DATETIME2      NOT NULL CONSTRAINT DF_products_created DEFAULT SYSUTCDATETIME(),
    updated_at  DATETIME2      NOT NULL CONSTRAINT DF_products_updated DEFAULT SYSUTCDATETIME()
);

-- ===== 3. Cart and wishlist =====
IF OBJECT_ID('dbo.cart_items','U') IS NULL
CREATE TABLE dbo.cart_items (
    user_id    INT NOT NULL CONSTRAINT FK_cart_user    FOREIGN KEY REFERENCES dbo.shopusers(id) ON DELETE CASCADE,
    product_id INT NOT NULL CONSTRAINT FK_cart_product FOREIGN KEY REFERENCES dbo.products(id),
    quantity   INT NOT NULL CONSTRAINT CK_cart_qty CHECK (quantity > 0),
    added_at   DATETIME2 NOT NULL CONSTRAINT DF_cart_added DEFAULT SYSUTCDATETIME(),
    CONSTRAINT PK_cart_items PRIMARY KEY (user_id, product_id)
);
IF OBJECT_ID('dbo.wishlist','U') IS NULL
CREATE TABLE dbo.wishlist (
    user_id    INT NOT NULL CONSTRAINT FK_wish_user    FOREIGN KEY REFERENCES dbo.shopusers(id) ON DELETE CASCADE,
    product_id INT NOT NULL CONSTRAINT FK_wish_product FOREIGN KEY REFERENCES dbo.products(id),
    added_at   DATETIME2 NOT NULL CONSTRAINT DF_wish_added DEFAULT SYSUTCDATETIME(),
    CONSTRAINT PK_wishlist PRIMARY KEY (user_id, product_id)
);

-- ===== 4. Orders, items, tracking history =====
IF OBJECT_ID('dbo.orders','U') IS NULL
CREATE TABLE dbo.orders (
    id               INT IDENTITY(1,1) CONSTRAINT PK_orders PRIMARY KEY,
    user_id          INT NOT NULL CONSTRAINT FK_orders_user FOREIGN KEY REFERENCES dbo.shopusers(id),
    total            DECIMAL(10,2) NOT NULL,
    status           NVARCHAR(20)  NOT NULL CONSTRAINT DF_orders_status DEFAULT 'Pending',
    shipping_address NVARCHAR(300) NULL,
    created_at       DATETIME2 NOT NULL CONSTRAINT DF_orders_created DEFAULT SYSUTCDATETIME(),
    updated_at       DATETIME2 NOT NULL CONSTRAINT DF_orders_updated DEFAULT SYSUTCDATETIME(),
    CONSTRAINT CK_orders_status CHECK (status IN ('Pending','Paid','Processing','Shipped','Out for delivery','Delivered','Cancelled'))
);
IF OBJECT_ID('dbo.order_items','U') IS NULL
CREATE TABLE dbo.order_items (
    id           INT IDENTITY(1,1) CONSTRAINT PK_order_items PRIMARY KEY,
    order_id     INT NOT NULL CONSTRAINT FK_oi_order   FOREIGN KEY REFERENCES dbo.orders(id) ON DELETE CASCADE,
    product_id   INT NOT NULL CONSTRAINT FK_oi_product FOREIGN KEY REFERENCES dbo.products(id),
    product_name NVARCHAR(150) NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,
    quantity     INT NOT NULL CONSTRAINT CK_oi_qty CHECK (quantity > 0)
);
IF OBJECT_ID('dbo.order_status_history','U') IS NULL
CREATE TABLE dbo.order_status_history (
    id         INT IDENTITY(1,1) CONSTRAINT PK_osh PRIMARY KEY,
    order_id   INT NOT NULL CONSTRAINT FK_osh_order FOREIGN KEY REFERENCES dbo.orders(id) ON DELETE CASCADE,
    status     NVARCHAR(20) NOT NULL,
    changed_at DATETIME2 NOT NULL CONSTRAINT DF_osh_changed DEFAULT SYSUTCDATETIME(),
    changed_by INT NULL
);

-- ===== 5. Virtual payments =====
IF OBJECT_ID('dbo.payment_methods','U') IS NULL
CREATE TABLE dbo.payment_methods (
    code      NVARCHAR(30) NOT NULL CONSTRAINT PK_payment_methods PRIMARY KEY,
    label     NVARCHAR(60) NOT NULL,
    is_active BIT NOT NULL CONSTRAINT DF_pm_active DEFAULT 1
);
IF OBJECT_ID('dbo.payments','U') IS NULL
CREATE TABLE dbo.payments (
    id         INT IDENTITY(1,1) CONSTRAINT PK_payments PRIMARY KEY,
    order_id   INT NOT NULL CONSTRAINT FK_pay_order  FOREIGN KEY REFERENCES dbo.orders(id) ON DELETE CASCADE,
    method     NVARCHAR(30) NOT NULL CONSTRAINT FK_pay_method FOREIGN KEY REFERENCES dbo.payment_methods(code),
    status     NVARCHAR(20) NOT NULL,
    masked_ref NVARCHAR(40) NOT NULL,   -- only a masked reference is stored, never full card numbers or CVC
    reference  NVARCHAR(40) NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    created_at DATETIME2 NOT NULL CONSTRAINT DF_pay_created DEFAULT SYSUTCDATETIME()
);

-- ===== 6. Sessions (so the app is stateless and can scale out) and audit log =====
IF OBJECT_ID('dbo.sessions','U') IS NULL
CREATE TABLE dbo.sessions (
    id      NVARCHAR(128) NOT NULL CONSTRAINT PK_sessions PRIMARY KEY,
    data    NVARCHAR(MAX) NOT NULL,
    expires DATETIME2 NOT NULL
);
IF OBJECT_ID('dbo.audit_log','U') IS NULL
CREATE TABLE dbo.audit_log (
    id         BIGINT IDENTITY(1,1) CONSTRAINT PK_audit PRIMARY KEY,
    user_id    INT NULL,
    action     NVARCHAR(60)  NOT NULL,
    detail     NVARCHAR(400) NULL,
    ip         NVARCHAR(45)  NULL,
    created_at DATETIME2 NOT NULL CONSTRAINT DF_audit_created DEFAULT SYSUTCDATETIME()
);

-- ===== 7. Indexes =====
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_products_category') CREATE INDEX IX_products_category ON dbo.products(category) INCLUDE (name, price, stock);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_orders_user')       CREATE INDEX IX_orders_user       ON dbo.orders(user_id, id DESC);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_order_items_order') CREATE INDEX IX_order_items_order ON dbo.order_items(order_id);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_osh_order')         CREATE INDEX IX_osh_order         ON dbo.order_status_history(order_id);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_sessions_expires')  CREATE INDEX IX_sessions_expires  ON dbo.sessions(expires);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name='IX_audit_created')     CREATE INDEX IX_audit_created     ON dbo.audit_log(created_at DESC);
