<!-- FILE: /app/views/auth/login.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SplashPOS</title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>SplashPOS</h1>
                <p>Multi-tenant POS & Inventory Management</p>
            </div>

            <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo View::escape($error); ?></div>
            <?php endif; ?>

            <form action="<?php echo APP_URL; ?>/auth/authenticate" method="POST" class="login-form">
                <?php echo View::csrfField(); ?>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <div class="login-footer">
                <h3>Demo Credentials:</h3>
                <div class="demo-credentials">
                    <p><strong>Platform Admin:</strong> admin / password</p>
                    <p><strong>ElectroMart Admin:</strong> electromart_admin / password</p>
                    <p><strong>ElectroMart Cashier:</strong> em_cashier1 / password</p>
                    <p><strong>FreshMarket Admin:</strong> freshmarket_admin / password</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
