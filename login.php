<?php
// login.php
$pageTitle = 'Login – Library Room Reservation';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

startSession();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['university_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $conn = getConnection();
        $result = pg_query_params($conn,
            'SELECT user_id, name, password_hash, role FROM "User" WHERE university_email=$1',
            [$email]
        );

        if ($row = pg_fetch_assoc($result)) {
            if ($password === $row['password_hash'] || password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['name']    = $row['name'];
                $_SESSION['role']    = $row['role'];
                pg_close($conn);
                header("Location: /index.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "No account found with that email.";
        }
        pg_close($conn);
    } else {
        $error = "Please fill in all fields.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="card" style="max-width:420px; margin:auto;">
        <h1>Login</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'loggedout'): ?>
            <div class="alert alert-success">You have been logged out.</div>
        <?php endif; ?>

        <form method="POST" action="/login.php">
            <label>University Email</label>
            <input type="email" name="university_email" placeholder="you@asu.edu"
                   value="<?php echo htmlspecialchars($_POST['university_email'] ?? ''); ?>" required autofocus>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
        </form>

        <p style="margin-top:14px; text-align:center;">
            Don't have an account? <a href="/register.php">Register here</a>
        </p>

        <hr style="margin:20px 0; border:none; border-top:1px solid #eee;">
        <p style="font-size:10pt; color:#888; text-align:center;">
            <strong>Demo credentials:</strong><br>
            Student: jsmith99@asu.edu / password123<br>
            Staff: treed_staff@asu.edu / password123
        </p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
