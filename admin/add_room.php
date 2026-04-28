<?php
// admin/add_room.php  – CREATE: Add a new study room
$pageTitle = 'Add Room – Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireStaff();
$conn = getConnection();

$branches = pg_fetch_all(pg_query($conn, "SELECT branch_id, branch_name FROM LibraryBranch ORDER BY branch_name")) ?: [];
$allAmenities = pg_fetch_all(pg_query($conn, "SELECT amenity_id, amenity_name FROM Amenity ORDER BY amenity_name")) ?: [];

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomNumber  = trim($_POST['room_number'] ?? '');
    $floor       = (int)($_POST['floor'] ?? 1);
    $capacity    = (int)($_POST['capacity'] ?? 1);
    $branchId    = (int)($_POST['branch_id'] ?? 0);
    $status      = $_POST['status'] ?? 'Available';
    $amenityIds  = $_POST['amenity_ids'] ?? [];

    if (empty($roomNumber))  $error = "Room number is required.";
    elseif ($capacity < 1)   $error = "Capacity must be at least 1.";
    elseif ($branchId < 1)   $error = "Please select a branch.";
    else {
        $ins = pg_query_params($conn,
            "INSERT INTO StudyRoom (room_number, floor, capacity, status, branch_id)
             VALUES ($1,$2,$3,$4,$5) RETURNING room_id",
            [$roomNumber, $floor, $capacity, $status, $branchId]
        );
        if ($ins && $row = pg_fetch_assoc($ins)) {
            $newRoomId = $row['room_id'];
            // Link amenities
            foreach ($amenityIds as $aid) {
                pg_query_params($conn,
                    "INSERT INTO RoomAmenity (room_id, amenity_id) VALUES ($1,$2) ON CONFLICT DO NOTHING",
                    [$newRoomId, (int)$aid]
                );
            }
            $success = "Room '{$roomNumber}' added successfully (ID #{$newRoomId}).";
        } else {
            $error = "Failed to add room: " . pg_last_error($conn);
        }
    }
}
pg_close($conn);
?>
<div class="container">
    <h1>Add New Study Room</h1>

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
        <form method="POST" action="/admin/add_room.php">
            <label>Room Number</label>
            <input type="text" name="room_number"
                   value="<?php echo htmlspecialchars($_POST['room_number'] ?? ''); ?>"
                   placeholder="e.g. H301" required>

            <div class="form-row">
                <div>
                    <label>Floor</label>
                    <input type="number" name="floor" min="0"
                           value="<?php echo (int)($_POST['floor'] ?? 1); ?>">
                </div>
                <div>
                    <label>Capacity</label>
                    <input type="number" name="capacity" min="1"
                           value="<?php echo (int)($_POST['capacity'] ?? 4); ?>" required>
                </div>
            </div>

            <label>Library Branch</label>
            <select name="branch_id" required>
                <option value="">— Select Branch —</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?php echo $b['branch_id']; ?>"
                        <?php echo (($_POST['branch_id'] ?? '') == $b['branch_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($b['branch_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Status</label>
            <select name="status">
                <option value="Available"   <?php echo (($_POST['status'] ?? 'Available') === 'Available')   ? 'selected' : ''; ?>>Available</option>
                <option value="Unavailable" <?php echo (($_POST['status'] ?? '') === 'Unavailable') ? 'selected' : ''; ?>>Unavailable</option>
            </select>

            <label>Amenities (optional, select all that apply)</label>
            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                <?php foreach ($allAmenities as $am): ?>
                    <label style="font-weight:normal; display:flex; align-items:center; gap:6px; width:auto;">
                        <input type="checkbox" name="amenity_ids[]"
                               value="<?php echo $am['amenity_id']; ?>"
                               <?php echo in_array($am['amenity_id'], $_POST['amenity_ids'] ?? []) ? 'checked' : ''; ?>
                               style="width:auto; margin:0;">
                        <?php echo htmlspecialchars($am['amenity_name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Add Room</button>
        </form>
        <p style="margin-top:10px;"><a href="/admin/dashboard.php">← Back to dashboard</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
