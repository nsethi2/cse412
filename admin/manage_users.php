<?php
// admin/manage_users.php  – READ/UPDATE/DELETE users
$pageTitle = 'Manage Users – Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireStaff();
$conn = getConnection();
$msg = '';

// Handle delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_user') {
    $delId = (int)($_POST['target_user_id'] ?? 0);
    // Prevent staff from deleting themselves
    if ($delId === (int)getCurrentUserId()) {
        $msg = "You cannot delete your own account.";
    } else {
        pg_query_params($conn, 'DELETE FROM "User" WHERE user_id=$1', [$delId]);
        $msg = "User #{$delId} deleted (their reservations were also removed).";
    }
}

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_role') {
    $targetId = (int)($_POST['target_user_id'] ?? 0);
    $newRole   = $_POST['new_role'] ?? '';
    if (in_array($newRole, ['Student','Faculty','Staff'])) {
        pg_query_params($conn, 'UPDATE "User" SET role=$1 WHERE user_id=$2', [$newRole, $targetId]);
        $msg = "User #{$targetId} role updated to {$newRole}.";
    }
}

// Fetch all users
$users = pg_fetch_all(pg_query($conn,
    'SELECT user_id, name, university_email, university_id, role, created_at FROM "User" ORDER BY created_at DESC'
)) ?: [];

pg_close($conn);
?>
<div class="container">
    <h1>Manage Users</h1>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="card">
        <table>
            <tr>
                <th>ID</th><th>Name</th><th>Email</th><th>Univ. ID</th>
                <th>Role</th><th>Joined</th><th>Actions</th>
            </tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['user_id']; ?></td>
                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                    <td><?php echo htmlspecialchars($u['university_email']); ?></td>
                    <td><?php echo htmlspecialchars($u['university_id']); ?></td>
                    <td>
                        <!-- Inline role change form -->
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="update_role">
                            <input type="hidden" name="target_user_id" value="<?php echo $u['user_id']; ?>">
                            <select name="new_role" onchange="this.form.submit()"
                                    style="padding:4px;font-size:10pt;width:auto;margin:0;">
                                <?php foreach (['Student','Faculty','Staff'] as $r): ?>
                                    <option <?php echo ($u['role'] === $r) ? 'selected' : ''; ?>>
                                        <?php echo $r; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td style="font-size:10pt; color:#888;"><?php echo substr($u['created_at'],0,10); ?></td>
                    <td>
                        <?php if ($u['user_id'] != getCurrentUserId()): ?>
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Delete user <?php echo htmlspecialchars(addslashes($u['name'])); ?> and all their reservations?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="target_user_id" value="<?php echo $u['user_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        <?php else: ?>
                            <span style="color:#aaa;font-size:10pt;">(you)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <a href="/admin/dashboard.php">← Back to dashboard</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
