<?php
// admin/edit_room.php  – UPDATE: Edit room details and amenities
$pageTitle = 'Edit Room – Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireStaff();
$conn = getConnection();

$roomId = (int)($_GET['id'] ?? $_POST['room_id'] ?? 0);
$error   = '';
$success = '';

$branches = pg_fetch_all(pg_query($conn, "SELECT branch_id, branch_name FROM LibraryBranch ORDER BY branch_name")) ?: [];
$allAmenities = pg_fetch_all(pg_query($conn, "SELECT amenity_id, amenity_name FROM Amenity ORDER BY amenity_name")) ?: [];

// Fetch room
$result = pg_query_params($conn, "SELECT * FROM StudyRoom WHERE room_id=$1", [$roomId]);
$room = pg_fetch_assoc($result);
if (!$room) {
    echo '<div class="container"><div class="alert alert-error">Room not found.</div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit();
}

// Current amenities
$curAmenResult = pg_query_params($conn, "SELECT amenity_id FROM RoomAmenity WHERE room_id=$1", [$roomId]);
$curAmenities = array_column(pg_fetch_all($curAmenResult) ?: [], 'amenity_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomNumber = trim($_POST['room_number'] ?? '');
    $floor      = (int)($_POST['floor']      ?? 0);
    $capacity   = (int)($_POST['capacity']   ?? 1);
    $branchId   = (int)($_POST['branch_id']  ?? 0);
    $status     = $_POST['status'] ?? 'Available';
    $amenityIds = $_POST['amenity_ids'] ?? [];

    if (empty($roomNumber)) $error = "Room number is required.";
    elseif ($capacity < 1)  $error = "Capacity must be at least 1.";
    else {
        pg_query_params($conn,
            "UPDATE StudyRoom SET room_number=$1, floor=$2, capacity=$3, status=$4, branch_id=$5
             WHERE room_id=$6",
            [$roomNumber, $floor, $capacity, $status, $branchId, $roomId]
        );
        // Sync amenities: delete then re-insert
        pg_query_params($conn, "DELETE FROM RoomAmenity WHERE room_id=$1", [$roomId]);
        foreach ($amenityIds as $aid) {
            pg_query_params($conn,
                "INSERT INTO RoomAmenity (room_id, amenity_id) VALUES ($1,$2)", [$roomId, (int)$aid]);
        }
        $success = "Room updated successfully.";
        $curAmenities = array_map('intval', $amenityIds);
        $room['room_number'] = $roomNumber;
        $room['floor']       = $floor;
        $room['capacity']    = $capacity;
        $room['status']      = $status;
        $room['branch_id']   = $branchId;
    }
}
pg_close($conn);
?>
<div class="container">
    <h1>Edit Room #<?php echo $roomId; ?></h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <a href="/admin/dashboard.php">← Back to dashboard</a>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width:520px;">
        <form method="POST" action="/admin/edit_room.php">
            <input type="hidden" name="room_id" value="<?php echo $roomId; ?>">

            <label>Room Number</label>
            <input type="text" name="room_number" value="<?php echo htmlspecialchars($room['room_number']); ?>" required>

            <div class="form-row">
                <div>
                    <label>Floor</label>
                    <input type="number" name="floor" min="0" value="<?php echo (int)$room['floor']; ?>">
                </div>
                <div>
                    <label>Capacity</label>
                    <input type="number" name="capacity" min="1" value="<?php echo (int)$room['capacity']; ?>" required>
                </div>
            </div>

            <label>Library Branch</label>
            <select name="branch_id" required>
                <?php foreach ($branches as $b): ?>
                    <option value="<?php echo $b['branch_id']; ?>"
                        <?php echo ($room['branch_id'] == $b['branch_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($b['branch_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Status</label>
            <select name="status">
                <option value="Available"   <?php echo ($room['status'] === 'Available')   ? 'selected' : ''; ?>>Available</option>
                <option value="Unavailable" <?php echo ($room['status'] === 'Unavailable') ? 'selected' : ''; ?>>Unavailable</option>
            </select>

            <label>Amenities</label>
            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                <?php foreach ($allAmenities as $am): ?>
                    <label style="font-weight:normal; display:flex; align-items:center; gap:6px; width:auto;">
                        <input type="checkbox" name="amenity_ids[]"
                               value="<?php echo $am['amenity_id']; ?>"
                               <?php echo in_array($am['amenity_id'], $curAmenities) ? 'checked' : ''; ?>
                               style="width:auto; margin:0;">
                        <?php echo htmlspecialchars($am['amenity_name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Save Changes</button>
        </form>
        <p style="margin-top:10px;"><a href="/admin/dashboard.php">← Back to dashboard</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
