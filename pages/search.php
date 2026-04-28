<?php
// pages/search.php  – READ: Search available rooms
$pageTitle = 'Find a Room – Library Room Reservation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$conn = getConnection();

// Load branches for dropdown
$branchResult = pg_query($conn, "SELECT branch_id, branch_name FROM LibraryBranch ORDER BY branch_name");
$branches = pg_fetch_all($branchResult) ?: [];

// Load amenities for checkboxes
$amenityResult = pg_query($conn, "SELECT amenity_id, amenity_name FROM Amenity ORDER BY amenity_name");
$allAmenities = pg_fetch_all($amenityResult) ?: [];

$rooms = [];
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searched   = true;
    $date       = $_POST['date'] ?? '';
    $startTime  = $_POST['start_time'] ?? '';
    $endTime    = $_POST['end_time'] ?? '';
    $capacity   = (int)($_POST['capacity'] ?? 1);
    $branchId   = $_POST['branch_id'] ?? '';
    $amenityIds = $_POST['amenity_ids'] ?? [];

    // Base query: rooms that are Available AND not double-booked in the requested time window
    $sql = "
        SELECT sr.room_id, sr.room_number, sr.floor, sr.capacity, sr.status,
               lb.branch_name,
               STRING_AGG(a.amenity_name, ', ' ORDER BY a.amenity_name) AS amenities
        FROM StudyRoom sr
        JOIN LibraryBranch lb ON lb.branch_id = sr.branch_id
        LEFT JOIN RoomAmenity ra ON ra.room_id = sr.room_id
        LEFT JOIN Amenity a ON a.amenity_id = ra.amenity_id
        WHERE sr.status = 'Available'
          AND sr.capacity >= $1
          AND sr.room_id NOT IN (
              SELECT room_id FROM Reservation
              WHERE date = $2
                AND status IN ('Confirmed','Pending')
                AND NOT (end_time <= $3 OR start_time >= $4)
          )
    ";
    $params = [$capacity, $date, $startTime, $endTime];
    $paramIdx = 5;

    if ($branchId !== '') {
        $sql .= " AND sr.branch_id = \$$paramIdx";
        $params[] = $branchId;
        $paramIdx++;
    }

    $sql .= " GROUP BY sr.room_id, sr.room_number, sr.floor, sr.capacity, sr.status, lb.branch_name";

    // Filter by required amenities (must have ALL selected)
    if (!empty($amenityIds)) {
        $sql .= " HAVING COUNT(DISTINCT CASE WHEN ra.amenity_id = ANY(\$$paramIdx) THEN ra.amenity_id END) = " . count($amenityIds);
        $params[] = '{' . implode(',', array_map('intval', $amenityIds)) . '}';
    }

    $sql .= " ORDER BY lb.branch_name, sr.floor, sr.room_number";

    $result = pg_query_params($conn, $sql, $params);
    $rooms = pg_fetch_all($result) ?: [];
}

pg_close($conn);
?>
<div class="container">
    <h1>Find an Available Room</h1>

    <div class="card">
        <form method="POST" action="/pages/search.php">
            <div class="form-row">
                <div>
                    <label>Date</label>
                    <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo htmlspecialchars($_POST['date'] ?? date('Y-m-d')); ?>" required>
                </div>
                <div>
                    <label>Start Time</label>
                    <input type="time" name="start_time"
                           value="<?php echo htmlspecialchars($_POST['start_time'] ?? '09:00'); ?>" required>
                </div>
                <div>
                    <label>End Time</label>
                    <input type="time" name="end_time"
                           value="<?php echo htmlspecialchars($_POST['end_time'] ?? '11:00'); ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Minimum Capacity</label>
                    <input type="number" name="capacity" min="1"
                           value="<?php echo (int)($_POST['capacity'] ?? 1); ?>" required>
                </div>
                <div>
                    <label>Library Branch (optional)</label>
                    <select name="branch_id">
                        <option value="">— Any Branch —</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?php echo $b['branch_id']; ?>"
                                <?php echo (($_POST['branch_id'] ?? '') == $b['branch_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($b['branch_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label>Required Amenities (optional, select all that apply)</label>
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

            <button type="submit" class="btn btn-primary">🔍 Search</button>
        </form>
    </div>

    <?php if ($searched): ?>
        <div class="card">
            <h2>Search Results</h2>
            <?php if (empty($rooms)): ?>
                <p style="color:#888;">No available rooms match your criteria. Try a different time or date.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Room</th>
                        <th>Branch</th>
                        <th>Floor</th>
                        <th>Capacity</th>
                        <th>Amenities</th>
                        <th>Action</th>
                    </tr>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['room_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['branch_name']); ?></td>
                            <td><?php echo htmlspecialchars($r['floor']); ?></td>
                            <td><?php echo htmlspecialchars($r['capacity']); ?> people</td>
                            <td><?php echo htmlspecialchars($r['amenities'] ?? '—'); ?></td>
                            <td>
                                <a href="/pages/book.php?room_id=<?php echo $r['room_id']; ?>&date=<?php echo urlencode($_POST['date']); ?>&start=<?php echo urlencode($_POST['start_time']); ?>&end=<?php echo urlencode($_POST['end_time']); ?>"
                                   class="btn btn-primary btn-sm">Reserve</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
