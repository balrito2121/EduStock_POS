# EduStock POS — School Supply Point-of-Sale and Inventory Management System
IT 114 Final Project | Local PHP/MySQL/XAMPP demonstration

## Installation (macOS XAMPP)
1. Back up the old project folder and export the old database (`db_pos`) in phpMyAdmin. This version creates **edustock_pos**, a separate database. It does not migrate or delete old data. Do not import the old SQL into the new database.
2. Extract `EduStock_POS_Company_Edition.zip` into `/Applications/XAMPP/xamppfiles/htdocs/` (use the mounted htdocs on XAMPP-VM). On Windows, use `C:\xampp\htdocs\`. The folder must be `EduStock_POS`, containing index.php directly.
3. Start Apache and MySQL in XAMPP Manager.
4. Open `http://localhost/phpmyadmin/`, select Import at the server level, and import `edustock_pos.sql` from the project folder. Confirm the `edustock_pos` database and seven tables. The schema contains fictional demo supplier records, six products, four categories, three active demo users and initial stock logs. No fake sales are inserted.
5. Open `http://localhost/EduStock_POS/`. If your browser still uses an old staff session, sign out or use a private browser window.
6. MySQL defaults: host 127.0.0.1, port 3306, user root, blank password, database edustock_pos. Edit conn.php only if your local settings differ. PHP 7.4+ (8.x recommended), 64-bit PHP, mysqli/mysqlnd, and MySQL/MariaDB with InnoDB are required.
7. If Apache returns HTTP 500 due to restricted .htaccess directives, move the SQL and README out of the web root, remove .htaccess for local use, and open `http://localhost/EduStock_POS/index.php` directly. Do not expose demo credentials or setup files to the internet.

## Demo credentials (new database only; case-sensitive)
| Role | Username | Password |
|---|---|---|
| Administrator | admin | Admin@12345 |
| Manager | manager | Manager@12345 |
| Cashier | cashier | Cashier@12345 |
Existing usernames are intentionally not overwritten when SQL is reimported. If credentials fail, ensure you selected the new database and used the new URL. These are public local demo credentials, not production credentials. Replace them and use a least-privilege database user before real deployment.

## Feature traceability to IT 114 template
| Requirement | Implementation |
|---|---|
| 1. Authentication & RBAC | login.php, register.php, authenticate.php, authorize.php, process_register.php, users.php; password hashing, sessions, CSRF, admin-only role and status changes, default inactive cashier registration |
| 2. POS & payment | pos.php, process_sale.php, receipt.php, my_sales.php; name/SKU/barcode search, keyboard-wedge scan, cart quantities, totals, discount, paid/change, unique receipt number, printable receipt, Cash/GCash/Card recording |
| 3. Inventory, categories & suppliers | inventory.php, catalog.php; add/edit products, category and supplier records; SKU, optional unique barcode, supplier contacts, cost/retail prices in PHP pesos, stock quantity and reorder thresholds |
| 4. Automated deduction & logging | process_sale.php, inventory.php, stock_logs.php; atomic sale/deduction/logging, initial and restock logs, low-stock and out-of-stock indicators |
| 5. Sales records & executive reports | reports.php, receipt.php; date/payment filters, KPI summaries, payment breakdown, complete transaction history, item-level receipt details, cashier/timestamps, CSV export |

The template also lists future recommendations (native mobile app, online ordering, integrated online payments, external stock notifications). These are not part of this local POS release. Supplier maintenance is implemented because it appears in the required features. Cash, GCash and Card are manually confirmed and recorded, not connected to payment gateways. Printable sales records are not BIR-registered tax invoices. Barcode scanner must act as a keyboard and send Enter; sample codes DEMO0001–DEMO0006 are fictional text codes, not commercial UPCs. Product and supplier maintenance uses add/edit, not hard deletion, to preserve history. No existing records are migrated automatically.

## Manual acceptance tests (after import)
1. Admin: sign in and verify dashboard and all menu links. Confirm four categories, two demo suppliers and six products. Eraser is low stock (8 / 10).
2. Categories & Suppliers: add a category and supplier, edit their details, confirm they are selectable in Inventory. Add a product with SKU TEST-001, barcode TEST0001, cost 5, retail 10, stock 10 and reorder 3. Edit price or description and confirm persisted values. Restock by 5; stock should become 15. Confirm initial and restock entries in Stock Movement Log.
3. Cashier: sign in; inventory, categories, stock logs, executive reports and staff roles must be inaccessible, including direct URL requests. Enter TEST0001 in POS search and press Enter. Add 2 units. Discount 2.00 and pay 20.00 using Cash. Expected subtotal 20.00, net 18.00, change 2.00, stock 13. Receipt should show items, quantity, cashier, time, and payment. Reprint via My Transactions.
4. Admin: verify dashboard revenue 18.00 (if no other sales), transaction details, date/payment filters and CSV. Verify the stock log shows -2 for the sale and the correct cashier. Edit product name; historical receipt should retain original product name.
5. Manager: verify inventory, categories/suppliers, stock logs and reports are accessible; Staff & Roles is not.
6. Register a new user. Login is blocked until admin activates the account. Admin may assign manager or cashier role. Verify inactive staff are blocked on the next authenticated request.
7. Check duplicate SKU/barcode, insufficient stock, invalid quantities, excessive discount and insufficient payment. Invalid transactions must not commit. Confirm each payment method can be recorded. Confirm cashiers cannot open another cashier's receipt by changing its ID.

## Verification scope
All 20 PHP files linted using PHP CLI; all inline JavaScript syntax checked; default password hashes verified. Local HTTP smoke tests cover root redirect, login/registration pages and access denial without authentication. The environment lacks MySQL/MariaDB and mysqli, so live database integration and physical barcode scanning must be verified in XAMPP using the acceptance tests above.
