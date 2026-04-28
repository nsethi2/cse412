<?php
// includes/header.php
// Shared navigation header for all pages
require_once __DIR__ . '/auth.php';
startSession();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Library Room Reservation'); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; font-size: 12pt; background: #f5f5f5; color: #333; }
        nav {
            background: #8C1D40; /* ASU Maroon */
            color: white; padding: 0 24px;
            display: flex; align-items: center; justify-content: space-between;
            height: 56px;
        }
        nav a { color: white; text-decoration: none; margin-left: 16px; font-size: 14px; }
        nav a:hover { text-decoration: underline; }
        .nav-brand { font-size: 18px; font-weight: bold; }
        .container { max-width: 960px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; border-radius: 6px; padding: 24px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }
        h1, h2 { margin-bottom: 16px; color: #8C1D40; }
        h3 { margin-bottom: 12px; color: #555; }
        label { display: block; margin-bottom: 4px; font-weight: bold; }
        input, select, textarea {
            width: 100%; padding: 8px 10px; margin-bottom: 14px;
            border: 1px solid #ccc; border-radius: 4px; font-size: 12pt;
        }
        .btn {
            display: inline-block; padding: 9px 20px; border: none; border-radius: 4px;
            cursor: pointer; font-size: 12pt; text-decoration: none; text-align: center;
        }
        .btn-primary { background: #8C1D40; color: white; }
        .btn-primary:hover { background: #6d1530; }
        .btn-danger  { background: #c0392b; color: white; }
        .btn-danger:hover  { background: #922b21; }
        .btn-secondary { background: #555; color: white; }
        .btn-secondary:hover { background: #333; }
        .btn-sm { padding: 5px 12px; font-size: 11pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #8C1D40; color: white; padding: 10px 12px; text-align: left; }
        td { padding: 9px 12px; border-bottom: 1px solid #eee; vertical-align: top; }
        tr:hover td { background: #fdf6f8; }
        .alert { padding: 12px 16px; border-radius: 4px; margin-bottom: 16px; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert-error   { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:10pt; font-weight:bold; }
        .badge-confirmed  { background:#d4edda; color:#155724; }
        .badge-cancelled  { background:#f8d7da; color:#721c24; }
        .badge-completed  { background:#d1ecf1; color:#0c5460; }
        .badge-pending    { background:#fff3cd; color:#856404; }
        .badge-available  { background:#d4edda; color:#155724; }
        .badge-unavailable{ background:#f8d7da; color:#721c24; }
        .form-row { display: flex; gap: 16px; }
        .form-row > div { flex: 1; }
    </style>
</head>
<body>
<nav>
    <span class="nav-brand">📚 Library Room Reservation</span>
    <div>
        <?php if (isLoggedIn()): ?>
            <span style="margin-right:8px">Hi, <?php echo htmlspecialchars(getCurrentUserName()); ?> (<?php echo getCurrentUserRole(); ?>)</span>
            <a href="/index.php">Home</a>
            <a href="/pages/search.php">Find a Room</a>
            <a href="/pages/my_reservations.php">My Reservations</a>
            <?php if (isStaff()): ?>
                <a href="/admin/dashboard.php">Admin</a>
            <?php endif; ?>
            <a href="/logout.php">Logout</a>
        <?php else: ?>
            <a href="/login.php">Login</a>
            <a href="/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
