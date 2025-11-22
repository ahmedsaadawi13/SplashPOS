<!-- FILE: /app/views/layouts/header.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? View::escape($title) . ' - ' : ''; ?>SplashPOS</title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <nav class="navbar">
        <div class="navbar-brand">
            <h1>SplashPOS</h1>
        </div>
        <ul class="navbar-menu">
            <li><a href="<?php echo APP_URL; ?>/dashboard" class="<?php echo View::isActive('dashboard'); ?>">Dashboard</a></li>

            <?php if (!isPlatformAdmin()): ?>
            <li><a href="<?php echo APP_URL; ?>/sales/pos" class="<?php echo View::isActive('sales/pos'); ?>">POS</a></li>
            <li><a href="<?php echo APP_URL; ?>/sales" class="<?php echo View::isActive('sales'); ?>">Sales</a></li>
            <li><a href="<?php echo APP_URL; ?>/products" class="<?php echo View::isActive('products'); ?>">Products</a></li>

            <?php if (hasRole(['tenant_admin', 'manager'])): ?>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Inventory</a>
                <ul class="dropdown-menu">
                    <li><a href="<?php echo APP_URL; ?>/stock">Stock Levels</a></li>
                    <li><a href="<?php echo APP_URL; ?>/stock/movements">Stock Movements</a></li>
                    <li><a href="<?php echo APP_URL; ?>/purchases">Purchase Orders</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Management</a>
                <ul class="dropdown-menu">
                    <li><a href="<?php echo APP_URL; ?>/customers">Customers</a></li>
                    <li><a href="<?php echo APP_URL; ?>/suppliers">Suppliers</a></li>
                    <li><a href="<?php echo APP_URL; ?>/categories">Categories</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (isTenantAdmin()): ?>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Settings</a>
                <ul class="dropdown-menu">
                    <li><a href="<?php echo APP_URL; ?>/branches">Branches</a></li>
                    <li><a href="<?php echo APP_URL; ?>/users">Users</a></li>
                    <li><a href="<?php echo APP_URL; ?>/tenant/settings">Business Settings</a></li>
                </ul>
            </li>
            <?php endif; ?>
            <?php endif; ?>

            <?php if (isPlatformAdmin()): ?>
            <li><a href="<?php echo APP_URL; ?>/tenants" class="<?php echo View::isActive('tenants'); ?>">Tenants</a></li>
            <li><a href="<?php echo APP_URL; ?>/subscriptions" class="<?php echo View::isActive('subscriptions'); ?>">Subscriptions</a></li>
            <?php endif; ?>
        </ul>
        <div class="navbar-user">
            <span><?php echo View::escape($_SESSION['full_name'] ?? 'User'); ?></span>
            <span class="role-badge"><?php echo View::escape($_SESSION['role'] ?? ''); ?></span>
            <a href="<?php echo APP_URL; ?>/auth/logout" class="btn-logout">Logout</a>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container">
        <?php echo View::flash('success'); ?>
        <?php echo View::flash('error'); ?>
