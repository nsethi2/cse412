<?php
// admin/dashboard.php  – Staff admin: view all reservations, rooms
$pageTitle = 'Admin Dashboard – Library Room Reservation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireStaff();
$conn = getConnection();
$msg  = '';

// Handle actions via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Staff: force-cancel any reservation
    if ($action === 'cancel_reservation') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        pg_query_params($conn,
            "UPDATE Reservation SET status='Cancelled' WHERE reservation_id=$1", [$resId]);
        $msg = "Reservation #{$resId} cancelled by staff.";
    }

    // Staff: toggle room status Available ↔ Unavailable
    if ($action === 'toggle_room') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        pg_query_params($conn,
            "UPDATE StudyRoom
             SET status = CASE WHEN status='Available' THEN 'Unavailable' ELSE 'Available' END
             WHERE room_id=$1",
            [$roomId]
        );
        $msg = "Room status updated.";
    }
}

// All upcoming / today reservations
$reservations = pg_fetch_all(pg_query($conn,
    "SELECT r.reservation_id, r.date, r.start_time, r.end_time, r.attendees, r.status,
            u.name AS user_name, u.university_email,
            sr.room_number, lb.branch_name
     FROM Reservation r
     JOIN \"User\" u ON u.user_id = r.user_id
     JOIN StudyRoom sr ON sr.room_id = r.room_id
     JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
     ORDER BY r.date DESC, r.start_time DESC
     LIMIT 50"
)) ?: [];

// All rooms with status
$rooms = pg_fetch_all(pg_query($conn,
    "SELECT sr.room_id, sr.room_number, sr.floor, sr.capacity, sr.status, lb.branch_name
     FROM StudyRoom sr JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
     ORDER BY lb.branch_name, sr.floor, sr.room_number"
)) ?: [];

pg_close($conn);
?>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
        <h1>Staff Admin Dashboard</h1>
        <div>
            <a href="/admin/add_room.php"    class="btn btn-primary btn-sm" style="margin-right:6px;">+ Add Room</a>
            <a href="/admin/manage_users.php" class="btn btn-secondary btn-sm">Manage Users</a>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <!-- Rooms -->
    <div class="card">
        <h2>All Study Rooms</h2>
        <table>
            <tr><th>Room</th><th>Branch</th><th>Floor</th><th>Capacity</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($rooms as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['room_number']); ?></td>
                    <td><?php echo htmlspecialchars($r['branch_name']); ?></td>
                    <td><?php echo $r['floor']; ?></td>
                    <td><?php echo $r['capacity']; ?></td>
                    <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo $r['status']; ?></span></td>
                    <td>
                        <a href="/admin/edit_room.php?id=<?php echo $r['room_id']; ?>"
                           class="btn btn-secondary btn-sm" style="margin-right:4px;">Edit</a>
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Toggle room status?');">
                            <input type="hidden" name="action" value="toggle_room">
                            <input type="hidden" name="room_id" value="<?php echo $r['room_id']; ?>">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                <?php echo ($r['status'] === 'Available') ? 'Set Unavailable' : 'Set Available'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- All Reservations -->
    <div class="card">
        <h2>All Reservations (Latest 50)</h2>
        <table>
            <tr><th>#</th><th>User</th><th>Room</th><th>Date</th><th>Time</th><th>Att.</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($reservations as $res): ?>
                <tr>
                    <td><?php echo $res['reservation_id']; ?></td>
                    <td><?php echo htmlspecialchars($res['user_name']); ?><br>
                        <small style="color:#999;"><?php echo htmlspecialchars($res['university_email']); ?></small></td>
                    <td><?php echo htmlspecialchars($res['room_number']); ?><br>
                        <small style="color:#999;"><?php echo htmlspecialchars($res['branch_name']); ?></small></td>
                    <td><?php echo htmlspecialchars($res['date']); ?></td>
                    <td><?php echo substr($res['start_time'],0,5) . '–' . substr($res['end_time'],0,5); ?></td>
                    <td><?php echo $res['attendees']; ?></td>
                    <td><span class="badge badge-<?php echo strtolower($res['status']); ?>"><?php echo $res['status']; ?></span></td>
                    <td>
                        <?php if (in_array($res['status'], ['Confirmed','Pending'])): ?>
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Cancel reservation #<?php echo $res['reservation_id']; ?>?');">
                                <input type="hidden" name="action"         value="cancel_reservation">
                                <input type="hidden" name="reservation_id" value="<?php echo $res['reservation_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        <?php else: ?>
                            <span style="color:#aaa;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
