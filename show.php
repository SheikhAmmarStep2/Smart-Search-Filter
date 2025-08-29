<?php
// Database connection
$host = "localhost";   // apna host likho
$user = "root";        // apna DB user
$pass = "";            // apna DB password
$db   = "sf_systems"; // apna DB name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Seeder logic
for ($i = 1; $i <= 50; $i++) {
    $name     = "User " . $i;
    $country  = "Country " . rand(1, 5);
    $zip      = str_pad(rand(10000, 99999), 5, "0", STR_PAD_LEFT);

    // Dummy address
    $address  = "Street " . rand(1, 100) . ", Block " . chr(rand(65, 90));

    // Lat/Long — zip ke hisaab se random but consistent generate karte hain
    $latitude  = (rand(2000000, 9000000) / 100000);   // 20.00000 – 90.00000
    $longitude = (rand(6000000, 13500000) / 100000);  // 60.00000 – 135.00000

    $sql = "INSERT INTO search (name, country, zip, address, latitude, longitude)
            VALUES ('$name', '$country', '$zip', '$address', '$latitude', '$longitude')";

    if (!$conn->query($sql)) {
        echo "Error: " . $conn->error . "\n";
    }
}

echo "50 records inserted successfully!";
$conn->close();