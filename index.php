<?php
include './config.php';

$apiKey = "AIzaSyCWn0gWGqSmPhN7fQ77nqjROcNunbeNhKI"; // apni Google API key yaha
$zip = $_POST['zip'] ?? '';
$resultData = [];
$msg = "";

if ($zip) {
    // 1️⃣ DB me ZIP check karo
    $stmt = $conn->prepare("SELECT * FROM search WHERE zip = ?");
    $stmt->bind_param("s", $zip);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // ZIP exists
        if (!empty($row['latitude']) && !empty($row['longitude'])) {
            // Lat/Lng already exist → direct show
            $resultData[] = $row;
            $msg = "📍 From DB → Lat/Lng already exists";
        } else {
            // Lat/Lng missing → API call
            $country = "US";
            $apiUrl = "https://maps.googleapis.com/maps/api/geocode/json?components=postal_code:$zip|country:$country&key=$apiKey";

            // cURL use karenge for safety
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $response = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($response, true);

            if (isset($data['status']) && $data['status'] === "OK") {
                $lat = $data['results'][0]['geometry']['location']['lat'];
                $lng = $data['results'][0]['geometry']['location']['lng'];

                // DB update
                $stmtUpdate = $conn->prepare("UPDATE search SET latitude=?, longitude=? WHERE zip=?");
                $stmtUpdate->bind_param("dds", $lat, $lng, $zip);
                $stmtUpdate->execute();

                $row['latitude'] = $lat;
                $row['longitude'] = $lng;
                $resultData[] = $row;
                $msg = "🌍 Lat/Lng fetched from Google API & updated in DB";
            } else {
                $msg = "Google API Error: " . ($data['status'] ?? "Unknown error");
            }
        }
    } else {
        // ZIP not exist
        $msg = "❌ ZIP is not here";
    }
} else {
    $msg = "❌ Please enter a ZIP";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>ZIP Search</title>
</head>
<body>
<h2>Search by ZIP</h2>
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
<?php endif; ?>

<p><?= $msg; ?></p>
</body>
</html>
