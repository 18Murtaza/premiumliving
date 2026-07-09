<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living Furniture - Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="landing-container">
        <div class="hero-section">
            <div class="logo">
                <h1>Premium Living Furniture</h1>
                <p>Quality Furniture for Every Home</p>
            </div>
            <div class="role-selection">
                <div class="role-card customer-card">
                    <div class="role-icon">👤</div>
                    <h2>Customer Portal</h2>
                    <p>Make orders, view order records, and manage your profile</p>
                    <div class="button-group">
                        <button class="btn btn-primary" onclick="location.href='login-customer.php'">Login</button>
                        <button class="btn btn-outline" onclick="location.href='register.php'">Register</button>
                    </div>
                </div>
                <div class="role-card staff-card">
                    <div class="role-icon">👔</div>
                    <h2>Staff Portal</h2>
                    <p>Manage furniture, materials, orders, and generate reports</p>
                    <button class="btn btn-secondary" onclick="location.href='login-staff.php'">Login as Staff</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>