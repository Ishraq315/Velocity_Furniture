<?php
echo "<!DOCTYPE html>
<html>
<head>
    <title>VELOCITY Furniture - Quick Start</title>
    <style>
        body { font-family: Arial; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; border-radius: 10px; }
        h1 { color: #410445; }
        h2 { color: #6a0572; margin-top: 30px; }
        .step { background: #f9f9f9; padding: 20px; margin: 20px 0; border-left: 4px solid #f3961c; }
        .button { display: inline-block; padding: 12px 25px; background: #410445; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px 10px 0; }
        .button:hover { background: #f3961c; }
        .success { color: green; }
        .error { color: red; }
        code { background: #f0f0f0; padding: 5px 10px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🛋️ VELOCITY Furniture - Setup Complete!</h1>
        <p>Welcome! Follow these steps to get started.</p>
        
        <h2>Step 1: Create Database</h2>
        <div class='step'>
            <p>Run the database setup script:</p>
            <a href='setup.php' class='button'>▶️ Run Setup</a>
            <p style='margin-top: 10px;'><small>This will create the database and tables.</small></p>
        </div>
        
        <h2>Step 2: Test API Connection</h2>
        <div class='step'>
            <p>Check if all systems are operational:</p>
            <a href='test-api.php' class='button'>▶️ Run API Tests</a>
            <p style='margin-top: 10px;'><small>This will verify database, tables, and API functions.</small></p>
        </div>
        
        <h2>Step 3: Register Account</h2>
        <div class='step'>
            <p>Create your first account:</p>
            <a href='register.html' class='button'>▶️ Register New Account</a>
            <p style='margin-top: 10px;'><small>Use any email and Bangladesh phone format (01XXXXXXXXX).</small></p>
        </div>
        
        <h2>Step 4: Login & Shop</h2>
        <div class='step'>
            <p>Login with admin account or your registered account:</p>
            <a href='login.html' class='button'>▶️ Login</a>
            <p style='margin-top: 10px;'>
                <strong>Admin Account:</strong><br>
                Username: <code>admin</code><br>
                Password: <code>admin123</code>
            </p>
        </div>
        
        <h2>Step 5: Start Shopping</h2>
        <div class='step'>
            <p>Browse and purchase products:</p>
            <a href='index.html' class='button'>▶️ Shop Now</a>
        </div>
        
        <h2>Admin Features</h2>
        <div class='step'>
            <p>After logging in as admin, access:</p>
            <a href='admin.html' class='button'>▶️ Admin Panel</a>
            <p style='margin-top: 10px;'><small>Manage products, orders, customers, and view reports.</small></p>
        </div>
        
        <hr style='margin: 40px 0;'>
        
        <h3>Quick Reference</h3>
        <table style='width: 100%; border-collapse: collapse;'>
            <tr style='background: #f0f0f0;'>
                <td style='padding: 10px; border: 1px solid #ddd;'><strong>Location</strong></td>
                <td style='padding: 10px; border: 1px solid #ddd;'><strong>URL</strong></td>
            </tr>
            <tr>
                <td style='padding: 10px; border: 1px solid #ddd;'>Main Site</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/</code></td>
            </tr>
            <tr style='background: #fafafa;'>
                <td style='padding: 10px; border: 1px solid #ddd;'>Setup</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/setup.php</code></td>
            </tr>
            <tr>
                <td style='padding: 10px; border: 1px solid #ddd;'>API Tests</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/test-api.php</code></td>
            </tr>
            <tr style='background: #fafafa;'>
                <td style='padding: 10px; border: 1px solid #ddd;'>Register</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/register.html</code></td>
            </tr>
            <tr>
                <td style='padding: 10px; border: 1px solid #ddd;'>Login</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/login.html</code></td>
            </tr>
            <tr style='background: #fafafa;'>
                <td style='padding: 10px; border: 1px solid #ddd;'>Admin Panel</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><code>http://localhost/Web_furniture/admin.html</code></td>
            </tr>
        </table>
        
        <hr style='margin: 40px 0;'>
        
        <h3>Need Help?</h3>
        <p>
            <strong>Issues?</strong><br>
            ✓ Make sure Apache and MySQL are running in XAMPP<br>
            ✓ Visit setup.php first to initialize the database<br>
            ✓ Check test-api.php for detailed diagnostics<br>
            ✓ Use Firefox/Chrome developer tools (F12) to see errors
        </p>
    </div>
</body>
</html>";
?>
