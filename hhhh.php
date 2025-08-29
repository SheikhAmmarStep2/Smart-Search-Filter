<?php
include './config.php';

$apiKey = "AIzaSyCWn0gWGqSmPhN7fQ77nqjROcNunbeNhKI";

if (isset($_POST['search'])) {
    $zip = $conn->real_escape_string($_POST['zip']);

    // Step 1: check agar ZIP already DB me hai
    $sql = "SELECT * FROM search WHERE zip = '$zip' LIMIT 1";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Pehle se record mil gaya
        while ($row = $result->fetch_assoc()) {
            $resultData[] = $row;
        }
    } else {
        // Step 2: Google API call
        $apiUrl = "https://maps.googleapis.com/maps/api/geocode/json?address=" . urlencode($zip) . "&key=$apiKey";
        $apiResponse = file_get_contents($apiUrl);
        $apiData = json_decode($apiResponse, true);

        // Debugging: check API response
        echo "<pre>API Response:\n";
        var_dump($apiData);
        echo "</pre>";

        if (!empty($apiData['results'][0]['geometry']['location'])) {
            $lat = $apiData['results'][0]['geometry']['location']['lat'];
            $lon = $apiData['results'][0]['geometry']['location']['lng'];

            // Country aur Address bhi le lete hain
            $address = $apiData['results'][0]['formatted_address'];
            $country = "";
            foreach ($apiData['results'][0]['address_components'] as $component) {
                if (in_array("country", $component['types'])) {
                    $country = $component['long_name'];
                    break;
                }
            }

            // Step 3: Save DB me
            $insert = "INSERT INTO search (name, country, zip, address, latitude, longitude) 
                       VALUES ('Auto Insert', '$country', '$zip', '$address', '$lat', '$lon')";
            if ($conn->query($insert) === TRUE) {
                $msg = "New ZIP added with lat/lon!";
                $sql = "SELECT * FROM search WHERE zip = '$zip' LIMIT 1";
                $result = $conn->query($sql);
                while ($row = $result->fetch_assoc()) {
                    $resultData[] = $row;
                }
            } else {
                $msg = "DB Insert error: " . $conn->error;
            }
        } else {
            $msg = "Google API se location nahi mili.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>ZIP Search</title>
</head>
<body>
    <h2>Enter ZIP</h2>
    <form method="POST">
        <input type="text" name="zip" placeholder="Enter ZIP" required>
        <button type="submit" name="search">Search</button>
    </form>

    <?php if (!empty($resultData)) : ?>
        <h3>Result:</h3>
        <table border="1" cellpadding="8">
            <tr>
                <th>Name</th>
                <th>Country</th>
                <th>ZIP</th>
                <th>Address</th>
                <th>Latitude</th>
                <th>Longitude</th>
            </tr>
            <?php foreach ($resultData as $row) : ?>
                <tr>
                    <td><?= $row['name']; ?></td>
                    <td><?= $row['country']; ?></td>
                    <td><?= $row['zip']; ?></td>
                    <td><?= $row['address']; ?></td>
                    <td><?= $row['latitude']; ?></td>
                    <td><?= $row['longitude']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php elseif (!empty($msg)) : ?>
        <p><?= $msg; ?></p>
    <?php endif; ?>
</body>
</html>
