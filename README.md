# CloudCart - scalable e-commerce demo (PHP 8.2 on Azure App Service + Azure SQL)

## Features
1. Product catalogue with search, categories, admin add/edit/delete and live stock updates
2. Cart and checkout (atomic stock decrement inside a SQL transaction)
3. Authentication: bcrypt passwords, account lockout, TOTP multi-factor, Microsoft (Entra ID) OAuth
4. Order tracking: status history, auto-refreshing status, admin status updates via a stored procedure
5. Scalability: stateless app (sessions and carts live in SQL), `/health.php`, REST API, CDN-ready image URLs
6. Wishlist
7. Virtual payments: card (Luhn), wallet, bank transfer; only masked references are stored

## 1. Database
Run in order against `myDatabase` (Query editor / Azure Data Studio / SSMS):
`sql/01_schema.sql`, `sql/02_seed.sql`, `sql/03_programmability.sql`. `sql/04_queries.sql` holds demo queries.

## 2. App settings (Web App > Settings > Environment variables)
| Name | Value |
|---|---|
| DB_SERVER | `tcp:mycardiffmet1.database.windows.net,1433` |
| DB_NAME | `myDatabase` |
| DB_USER | `myadmin` |
| DB_PASS | the SQL password |
| CDN_BASE_URL | optional, e.g. your Front Door/CDN host for product images |
| OAUTH_CLIENT_ID, OAUTH_CLIENT_SECRET, OAUTH_REDIRECT_URI, OAUTH_TENANT | optional, for "Sign in with Microsoft" |

Also set **HTTPS Only = On** and minimum TLS 1.2 on the Web App.

### Microsoft sign-in (optional)
Entra ID > App registrations > New registration. Redirect URI (Web): `https://<your-site>/oauth_callback.php`.
Certificates & secrets > New client secret. Put the Application (client) ID in `OAUTH_CLIENT_ID`, the secret *value* in
`OAUTH_CLIENT_SECRET`, the redirect URI in `OAUTH_REDIRECT_URI`. Use tenant `common` for any Microsoft account, or your tenant ID.

## 3. Deploy
Replace the repository contents with this project, delete the old `process_register.php`, `success.php` and the root-level
`main_firstwebpage-jc.yml`, then push to `main`. GitHub Actions lints, scans for secrets, deploys and smoke-tests `/health.php`.

## 4. First run
Register, then promote yourself: `UPDATE dbo.shopusers SET user_role='admin' WHERE email='you@example.com';`
Test cards: `4242 4242 4242 4242` approves, `4000 0000 0000 0002` declines (any future expiry, any CVC).

## Notes
- Sessions in SQL mean any scaled-out instance can serve any user, so ARR affinity is not required.
- Accounts created through Microsoft sign-in match local accounts by email; fine for a coursework demo, but a production system should require a verified email.
- Never commit credentials: everything secret comes from environment variables (or Key Vault references).
