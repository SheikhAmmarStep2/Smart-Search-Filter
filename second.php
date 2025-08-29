<?php
include './config.php';

$resultData = [];
if (isset($_POST['search'])) {
    $zip = $conn->real_escape_string($_POST['zip']);

    // 1) Pehle zip code ka lat/lon nikalo
    $sqlZip = "SELECT latitude, longitude FROM search WHERE zip = '$zip' LIMIT 1";
    $resZip = $conn->query($sqlZip);

    if ($resZip->num_rows > 0) {
        $rowZip = $resZip->fetch_assoc();
        $lat = $rowZip['latitude'];
        $lon = $rowZip['longitude'];

        // 2) 70 km ke radius ke andar data lao
        $sql = "
            SELECT name, country, zip, address, latitude, longitude,
            (6371 * ACOS(
                COS(RADIANS($lat)) * COS(RADIANS(latitude)) *
                COS(RADIANS(longitude) - RADIANS($lon)) +
                SIN(RADIANS($lat)) * SIN(RADIANS(latitude))
            )) AS distance
            FROM search
            HAVING distance <= 70
            ORDER BY distance ASC
        ";

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $resultData[] = $row;
            }
        } else {
            $msg = "No records found within 70 km.";
        }
    } else {
        $msg = "ZIP not found in database.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Search by ZIP with Radius</title>
</head>
<body>
    <h2>Search Record by ZIP Code (70 km radius)</h2>
    <form method="POST">
        <input type="text" name="zip" placeholder="Enter ZIP Code" required>
        <button type="submit" name="search">Search</button>
    </form>

    <?php if (!empty($resultData)) : ?>
        <h3>Search Result (within 70 km):</h3>
        <table border="1" cellpadding="8">
            <tr>
                <th>Name</th>
                <th>Country</th>
                <th>ZIP</th>
                <th>Address</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Distance (km)</th>
            </tr>
            <?php foreach ($resultData as $row) : ?>
                <tr>
                    <td><?= $row['name']; ?></td>
                    <td><?= $row['country']; ?></td>
                    <td><?= $row['zip']; ?></td>
                    <td><?= $row['address']; ?></td>
                    <td><?= $row['latitude']; ?></td>
                    <td><?= $row['longitude']; ?></td>
                    <td><?= round($row['distance'], 2); ?> km</td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php elseif (isset($msg)) : ?>
        <p><?= $msg; ?></p>
    <?php endif; ?>
</body>
</html>
