<?php
// pages/my_reservations.php  – READ: List own reservations; UPDATE: cancel
$pageTitle = 'My Reservations – Library Room Reservation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$userId = getCurrentUserId();
$conn   = getConnection();
$msg    = '';

// Handle cancellation (UPDATE status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $resId = (int)($_POST['reservation_id'] ?? 0);

    // Confirm the reservation belongs to this user and is cancellable
    $check = pg_query_params($conn,
        "SELECT reservation_id FROM Reservation
         WHERE reservation_id=$1 AND user_id=$2 AND status IN ('Confirmed','Pending')",
        [$resId, $userId]
    );
    if (pg_num_rows($check) > 0) {
        pg_query_params($conn,
            "UPDATE Reservation SET status='Cancelled' WHERE reservation_id=$1",
            [$resId]
        );
        $msg = "Reservation #{$resId} has been cancelled.";
    } else {
        $msg = "Could not cancel that reservation.";
    }
}

// Fetch all reservations for this user
$result = pg_query_params($conn,
    "SELECT r.reservation_id, r.date, r.start_time, r.end_time, r.attendees, r.status,
            sr.room_number, sr.floor, lb.branch_name
     FROM Reservation r
     JOIN StudyRoom sr ON sr.room_id = r.room_id
     JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
     WHERE r.user_id = $1
     ORDER BY r.date DESC, r.start_time DESC",
    [$userId]
);
$reservations = pg_fetch_all($result) ?: [];

pg_close($conn);
?>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <h1>My Reservations</h1>
        <a href="/pages/search.php" class="btn btn-primary">+ New Reservation</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="card">
        <?php if (empty($reservations)): ?>
            <p style="color:#888;">You have no reservations yet. <a href="/pages/search.php">Find a room →</a></p>
        <?php else: ?>
            <table>
                <tr>
                    <th>#</th>
                    <th>Room</th>
                    <th>Branch</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Attendees</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td><?php echo $res['reservation_id']; ?></td>
                        <td><?php echo htmlspecialchars($res['room_number']); ?> (Fl.<?php echo $res['floor']; ?>)</td>
                        <td><?php echo htmlspecialchars($res['branch_name']); ?></td>
                        <td><?php echo htmlspecialchars($res['date']); ?></td>
                        <td><?php echo substr($res['start_time'],0,5) . ' – ' . substr($res['end_time'],0,5); ?></td>
                        <td><?php echo $res['attendees']; ?></td>
                        <td>
                            <span class="badge badge-<?php echo strtolower($res['status']); ?>">
                                <?php echo $res['status']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($res['status'], ['Confirmed','Pending'])): ?>
                                <!-- Edit -->
                                <a href="/pages/edit_reservation.php?id=<?php echo $res['reservation_id']; ?>"
                                   class="btn btn-secondary btn-sm" style="margin-right:4px;">Edit</a>
                                <!-- Cancel -->
                                <form method="POST" action="/pages/my_reservations.php" style="display:inline;"
                                      onsubmit="return confirm('Cancel reservation #<?php echo $res['reservation_id']; ?>?');">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="reservation_id" value="<?php echo $res['reservation_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#aaa; font-size:10pt;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
