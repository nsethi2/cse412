<?php
// register.php  
$pageTitle = 'Register – Library Room Reservation';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

startSession();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $email     = trim($_POST['university_email'] ?? '');
    $uid       = trim($_POST['university_id'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = $_POST['role'] ?? 'Student';

    // Validation
    if (empty($name))     $errors[] = "Name is required.";
    if (empty($email))    $errors[] = "University email is required.";
    if (empty($uid))      $errors[] = "University ID is required.";
    if (strlen($password) < 6)  $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";
    if (!in_array($role, ['Student','Faculty','Staff'])) $errors[] = "Invalid role.";

    if (empty($errors)) {
        $conn = getConnection();

        // Check for duplicate email or university ID
        $check = pg_query_params($conn,
            'SELECT user_id FROM "User" WHERE university_email=$1 OR university_id=$2',
            [$email, $uid]
        );
        if (pg_num_rows($check) > 0) {
            $errors[] = "An account with that email or university ID already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $result = pg_query_params($conn,
                'INSERT INTO "User" (name, university_email, university_id, password_hash, role)
                 VALUES ($1, $2, $3, $4, $5)',
                [$name, $email, $uid, $hash, $role]
            );
            if ($result) {
                $success = "Account created! <a href='/login.php'>Click here to login.</a>";
            } else {
                $errors[] = "Registration failed: " . pg_last_error($conn);
            }
        }
        pg_close($conn);
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="card" style="max-width:480px; margin:auto;">
        <h1>Create Account</h1>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" action="/register.php">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>

            <label>University Email</label>
            <input type="email" name="university_email" value="<?php echo htmlspecialchars($_POST['university_email'] ?? ''); ?>" required>

            <label>University ID</label>
            <input type="text" name="university_id" value="<?php echo htmlspecialchars($_POST['university_id'] ?? ''); ?>" required>

            <label>Password (min 6 characters)</label>
            <input type="password" name="password" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>

            <label>Role</label>
            <select name="role">
                <option value="Student" <?php echo (($_POST['role'] ?? '') === 'Student') ? 'selected' : ''; ?>>Student</option>
                <option value="Faculty" <?php echo (($_POST['role'] ?? '') === 'Faculty') ? 'selected' : ''; ?>>Faculty</option>
                <option value="Staff"   <?php echo (($_POST['role'] ?? '') === 'Staff')   ? 'selected' : ''; ?>>Staff</option>
            </select>

            <button type="submit" class="btn btn-primary" style="width:100%;">Register</button>
        </form>
        <p style="margin-top:14px; text-align:center;">Already have an account? <a href="/login.php">Login</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
