<?php
// index.php  – Home page
$pageTitle = 'Home – Library Room Reservation';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$conn = getConnection();

// Pull quick stats for the home page
$totalRooms   = pg_fetch_result(pg_query($conn, "SELECT COUNT(*) FROM StudyRoom"), 0, 0);
$availRooms   = pg_fetch_result(pg_query($conn, "SELECT COUNT(*) FROM StudyRoom WHERE status='Available'"), 0, 0);
$todayBookings = pg_fetch_result(pg_query($conn, "SELECT COUNT(*) FROM Reservation WHERE date = CURRENT_DATE AND status='Confirmed'"), 0, 0);

pg_close($conn);
?>
<div class="container">
    <div class="card" style="text-align:center; padding:40px;">
        <h1 style="font-size:26pt;">Library Study Room Reservation</h1>
        <p style="font-size:13pt; color:#666; margin:12px 0 28px;">
            Search for available study rooms, make reservations, and manage your bookings — all in one place.
        </p>
        <?php if (!isLoggedIn()): ?>
            <a href="/login.php"    class="btn btn-primary" style="margin-right:10px;">Login</a>
            <a href="/register.php" class="btn btn-secondary">Create Account</a>
        <?php else: ?>
            <a href="/pages/search.php" class="btn btn-primary" style="margin-right:10px;">🔍 Find a Room</a>
            <a href="/pages/my_reservations.php" class="btn btn-secondary">📋 My Reservations</a>
        <?php endif; ?>
    </div>

    <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <div class="card" style="flex:1; min-width:180px; text-align:center;">
            <div style="font-size:32pt; color:#8C1D40;"><?php echo $totalRooms; ?></div>
            <div style="color:#666;">Total Rooms</div>
        </div>
        <div class="card" style="flex:1; min-width:180px; text-align:center;">
            <div style="font-size:32pt; color:#27ae60;"><?php echo $availRooms; ?></div>
            <div style="color:#666;">Rooms Available</div>
        </div>
        <div class="card" style="flex:1; min-width:180px; text-align:center;">
            <div style="font-size:32pt; color:#2980b9;"><?php echo $todayBookings; ?></div>
            <div style="color:#666;">Bookings Today</div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
