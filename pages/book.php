<?php
// pages/book.php  – CREATE: Make a reservation
$pageTitle = 'Book a Room – Library Room Reservation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$conn = getConnection();

$roomId    = (int)($_GET['room_id'] ?? $_POST['room_id'] ?? 0);
$date      = $_GET['date']  ?? $_POST['date']       ?? date('Y-m-d');
$startTime = $_GET['start'] ?? $_POST['start_time'] ?? '09:00';
$endTime   = $_GET['end']   ?? $_POST['end_time']   ?? '11:00';

// Fetch room details
$roomResult = pg_query_params($conn,
    "SELECT sr.*, lb.branch_name FROM StudyRoom sr
     JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
     WHERE sr.room_id = $1",
    [$roomId]
);
$room = pg_fetch_assoc($roomResult);

if (!$room) {
    echo '<div class="container"><div class="alert alert-error">Room not found.</div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit();
}

// Fetch amenities for the room
$amenResult = pg_query_params($conn,
    "SELECT a.amenity_name FROM Amenity a
     JOIN RoomAmenity ra ON ra.amenity_id = a.amenity_id
     WHERE ra.room_id = $1 ORDER BY a.amenity_name",
    [$roomId]
);
$amenities = pg_fetch_all($amenResult) ?: [];

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendees  = (int)($_POST['attendees'] ?? 1);
    $bookDate   = $_POST['date'] ?? '';
    $bookStart  = $_POST['start_time'] ?? '';
    $bookEnd    = $_POST['end_time'] ?? '';
    $userId     = getCurrentUserId();

    // Validation
    if ($attendees < 1) {
        $error = "Attendees must be at least 1.";
    } elseif ($attendees > (int)$room['capacity']) {
        $error = "Attendees ({$attendees}) exceeds room capacity ({$room['capacity']}).";
    } elseif ($bookStart >= $bookEnd) {
        $error = "Start time must be before end time.";
    } else {
        // Check for conflicts
        $conflict = pg_query_params($conn,
            "SELECT reservation_id FROM Reservation
             WHERE room_id = $1 AND date = $2 AND status IN ('Confirmed','Pending')
               AND NOT (end_time <= $3 OR start_time >= $4)",
            [$roomId, $bookDate, $bookStart, $bookEnd]
        );
        if (pg_num_rows($conflict) > 0) {
            $error = "That room is already booked during that time slot. Please choose a different time.";
        } else {
            // Insert reservation
            $ins = pg_query_params($conn,
                "INSERT INTO Reservation (date, start_time, end_time, attendees, status, user_id, room_id)
                 VALUES ($1, $2, $3, $4, 'Confirmed', $5, $6)
                 RETURNING reservation_id",
                [$bookDate, $bookStart, $bookEnd, $attendees, $userId, $roomId]
            );
            if ($ins && $row = pg_fetch_assoc($ins)) {
                $success = "Reservation #" . $row['reservation_id'] . " confirmed! 🎉";
            } else {
                $error = "Booking failed: " . pg_last_error($conn);
            }
        }
    }
}

pg_close($conn);
?>
<div class="container">
    <h1>Reserve a Room</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <a href="/pages/my_reservations.php">View my reservations →</a>
        </div>
    <?php endif; ?>

    <div style="display:flex; gap:20px; flex-wrap:wrap;">
        <!-- Room details -->
        <div class="card" style="flex:1; min-width:220px;">
            <h2>Room Details</h2>
            <p><strong>Room:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
            <p><strong>Branch:</strong> <?php echo htmlspecialchars($room['branch_name']); ?></p>
            <p><strong>Floor:</strong> <?php echo htmlspecialchars($room['floor']); ?></p>
            <p><strong>Capacity:</strong> <?php echo htmlspecialchars($room['capacity']); ?> people</p>
            <p><strong>Status:</strong>
                <span class="badge badge-<?php echo strtolower($room['status']); ?>">
                    <?php echo htmlspecialchars($room['status']); ?>
                </span>
            </p>
            <?php if ($amenities): ?>
                <p style="margin-top:10px;"><strong>Amenities:</strong><br>
                    <?php foreach ($amenities as $am): ?>
                        <span style="display:inline-block; background:#f0e6ec; padding:2px 8px; border-radius:10px; margin:2px 2px 0 0; font-size:10pt;">
                            <?php echo htmlspecialchars($am['amenity_name']); ?>
                        </span>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Booking form -->
        <div class="card" style="flex:2; min-width:280px;">
            <h2>Reservation Details</h2>
            <form method="POST" action="/pages/book.php">
                <input type="hidden" name="room_id" value="<?php echo $roomId; ?>">

                <label>Date</label>
                <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>"
                       value="<?php echo htmlspecialchars($_POST['date'] ?? $date); ?>" required>

                <div class="form-row">
                    <div>
                        <label>Start Time</label>
                        <input type="time" name="start_time"
                               value="<?php echo htmlspecialchars($_POST['start_time'] ?? $startTime); ?>" required>
                    </div>
                    <div>
                        <label>End Time</label>
                        <input type="time" name="end_time"
                               value="<?php echo htmlspecialchars($_POST['end_time'] ?? $endTime); ?>" required>
                    </div>
                </div>

                <label>Number of Attendees (max <?php echo $room['capacity']; ?>)</label>
                <input type="number" name="attendees" min="1" max="<?php echo $room['capacity']; ?>"
                       value="<?php echo (int)($_POST['attendees'] ?? 1); ?>" required>

                <button type="submit" class="btn btn-primary" style="width:100%;">Confirm Reservation</button>
            </form>
            <p style="margin-top:10px;">
                <a href="/pages/search.php">← Back to Search</a>
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
