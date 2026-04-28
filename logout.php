<?php
// logout.php
require_once __DIR__ . '/includes/auth.php';
startSession();
session_destroy();
header("Location: /login.php?msg=loggedout");
exit();
?>
