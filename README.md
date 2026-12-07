RETAIL MANAGEMENT SYSTEM (PHP + MySQL)

1. MySQL Workbench: connect to your server, File > Open SQL Script > database/rms_db.sql, click the lightning icon to run it. This creates rms_db.
2. Copy this folder to C:\xampp\htdocs\rms  (start Apache in XAMPP; MySQL can be the Workbench server - same one on port 3306).
3. Edit includes/config.php if your MySQL user/password/port differ (XAMPP default: root, empty password).
4. Open http://localhost/rms/ - the first time, you create the administrator account.
5. Remove the sample rows in the SQL script if you do not want them.

Roles: Administrator = everything. Cashier = dashboard, new sale, credits, customers, returns.
