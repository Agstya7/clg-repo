# UrbanBasket PHP and MySQL

The PHP version uses the supplied UrbanBasket pages as its base. The college assignment PDF describes admissions CRUD; for the ShopEase instruction, that pattern is applied to the store catalog, cart, checkout, and contact form.

Run: start MySQL in XAMPP, import schema.sql in phpMyAdmin, then start the PHP server from PowerShell:

$env:ADMIN_PASSWORD = "choose-a-local-admin-password"
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "C:\Agstya\site replica"

Open http://127.0.0.1:8000/. Admin product CRUD: /admin_products.php. Default DB settings are 127.0.0.1, database shopease_db, user root, blank password; set DB_HOST, DB_NAME, DB_USER, DB_PASS if needed. Do not commit real credentials.

Study for viva: $_GET and $_POST, PHP sessions, PDO prepared statements, server-side validation, htmlspecialchars, CRUD, and database transactions. Original HTML files are retained.