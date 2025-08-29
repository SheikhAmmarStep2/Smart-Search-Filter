<?php
$host = "localhost";   // XAMPP me localhost
$user = "root";        // default XAMPP user
$pass = "";            // default XAMPP password (empty hota hai)
$db   = "sf_systems"; // apna database ka naam likh

// Connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "✅ Database connected successfully!";
}
?>
