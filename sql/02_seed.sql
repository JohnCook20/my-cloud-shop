-- Reference and demo data. Safe to re-run.
IF NOT EXISTS (SELECT 1 FROM dbo.payment_methods)
INSERT INTO dbo.payment_methods (code, label) VALUES
 ('card',   'Virtual card'),
 ('wallet', 'Virtual wallet'),
 ('bank',   'Virtual bank transfer');

IF NOT EXISTS (SELECT 1 FROM dbo.products)
INSERT INTO dbo.products (name, description, price, stock, category) VALUES
 ('Wireless Headphones',  'Over-ear Bluetooth headphones, 30h battery',   59.99, 25, 'Electronics'),
 ('USB-C Charger 65W',    'Fast GaN charger for laptops and phones',      29.99, 40, 'Electronics'),
 ('Mechanical Keyboard',  'Compact 75% layout, hot-swappable switches',   89.00, 15, 'Electronics'),
 ('Laptop Backpack',      'Water-resistant 20L backpack with USB port',   44.50, 30, 'Accessories'),
 ('Insulated Water Bottle','750ml stainless steel, keeps cold 24h',       18.00, 60, 'Accessories'),
 ('Desk Lamp',            'LED lamp with adjustable colour temperature',  24.99, 20, 'Home'),
 ('Notebook Set (3 pack)','A5 dotted notebooks, recycled paper',           9.50, 100,'Stationery'),
 ('Gel Pen Set',          'Pack of 12 assorted colours',                   7.25, 80, 'Stationery');

-- After you register an account, make yourself admin (replace the email, then run just this line):
-- UPDATE dbo.shopusers SET user_role = 'admin' WHERE email = 'you@example.com';
