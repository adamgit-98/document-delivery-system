<?php
// db.php - Database connection

$host = 'localhost';  // Database host
$dbname = 'documenttracking_v2';  // Database name
$username = 'root';  // Database username
$password = '';  // Database password

// Create PDO instance for database connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
