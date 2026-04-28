<?php
// includes/db.php
// Database connection configuration
// For graders, update these values to match your PostgreSQL setup

define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'library_reservation');
define('DB_USER', 'postgres');      // Change to your PostgreSQL username
define('DB_PASS', 'postgres');  // Change to your PostgreSQL password

function getConnection() {
    $connStr = "host=" . DB_HOST .
               " port=" . DB_PORT .
               " dbname=" . DB_NAME .
               " user=" . DB_USER .
               " password=" . DB_PASS;

    $conn = pg_connect($connStr);

    if (!$conn) {
        die("Database connection failed. Please check your credentials in includes/db.php.");
    }

    return $conn;
}
?>
