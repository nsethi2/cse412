<?php
// pages/edit_reservation.php  – UPDATE: Modify an existing reservation
$pageTitle = 'Edit Reservation – Library Room Reservation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$userId = getCurrentUserId();
$conn   = getConnection();
$resId  = (int)($_GET['id'] ?? $_POST['reservation_id'] ?? 0);
$error  = '';
$success = '';

// Fetch reservation (must belong to this user)
$result = pg_query_params($conn,
    "SELECT r.*, sr.room_number, sr.capacity, lb.branch_name
     FROM Reservation r
     JOIN StudyRoom sr ON sr.room_id = r.room_id
     JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
     WHERE r.reservation_id=$1 AND r.user_id=$2",
    [$resId, $userId]
);
$res = pg_fetch_assoc($result);

if (!$res) {
    echo '<div class="container"><div class="alert alert-error">Reservation not found or access denied.</div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit();
}

if (!in_array($res['status'], ['Confirmed','Pending'])) {
    echo '<div class="container"><div class="alert alert-error">Only active reservations can be edited.</div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newDate      = $_POST['date']       ?? $res['date'];
    $newStart     = $_POST['start_time'] ?? $res['start_time'];
    $newEnd       = $_POST['end_time']   ?? $res['end_time'];
    $newAttendees = (int)($_POST['attendees'] ?? $res['attendees']);

    if ($newStart >= $newEnd) {
        $error = "Start time must be before end time.";
    } elseif ($newAttendees < 1 || $newAttendees > (int)$res['capacity']) {
        $error = "Attendees must be between 1 and {$res['capacity']}.";
    } else {
        // Check for conflicts (exclude this reservation itself)
        $conflict = pg_query_params($conn,
            "SELECT reservation_id FROM Reservation
             WHERE room_id=$1 AND date=$2 AND status IN ('Confirmed','Pending')
               AND reservation_id <> $3
               AND NOT (end_time <= $4 OR start_time >= $5)",
            [$res['room_id'], $newDate, $resId, $newStart, $newEnd]
        );
        if (pg_num_rows($conflict) > 0) {
            $error = "That time slot is already taken for this room.";
        } else {
            pg_query_params($conn,
                "UPDATE Reservation
                 SET date=$1, start_time=$2, end_time=$3, attendees=$4
                 WHERE reservation_id=$5",
                [$newDate, $newStart, $newEnd, $newAttendees, $resId]
            );
            $success = "Reservation #{$resId} updated successfully.";
            // Refresh data
            $res['date']       = $newDate;
            $res['start_time'] = $newStart;
            $res['end_time']   = $newEnd;
            $res['attendees']  = $newAttendees;
        }
    }
}

pg_close($conn);
?>
<div class="container">
    <h1>Edit Reservation #<?php echo $resId; ?></h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <a href="/pages/my_reservations.php">← Back to my reservations</a>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width:500px;">
        <p style="margin-bottom:14px;">
            <strong>Room:</strong> <?php echo htmlspecialchars($res['room_number']); ?> —
            <?php echo htmlspecialchars($res['branch_name']); ?> (cap. <?php echo $res['capacity']; ?>)
        </p>

        <form method="POST" action="/pages/edit_reservation.php">
            <input type="hidden" name="reservation_id" value="<?php echo $resId; ?>">

            <label>Date</label>
            <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>"
                   value="<?php echo htmlspecialchars($res['date']); ?>" required>

            <div class="form-row">
                <div>
                    <label>Start Time</label>
                    <input type="time" name="start_time"
                           value="<?php echo htmlspecialchars(substr($res['start_time'],0,5)); ?>" required>
                </div>
                <div>
                    <label>End Time</label>
                    <input type="time" name="end_time"
                           value="<?php echo htmlspecialchars(substr($res['end_time'],0,5)); ?>" required>
                </div>
            </div>

            <label>Number of Attendees</label>
            <input type="number" name="attendees" min="1" max="<?php echo $res['capacity']; ?>"
                   value="<?php echo (int)$res['attendees']; ?>" required>

            <button type="submit" class="btn btn-primary" style="width:100%;">Save Changes</button>
        </form>
        <p style="margin-top:10px;"><a href="/pages/my_reservations.php">← Cancel and go back</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
