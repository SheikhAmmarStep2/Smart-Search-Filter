<?php
include './config.php';

$apiKey = "AIzaSyCWn0gWGqSmPhN7fQ77nqjROcNunbeNhKI";
$zip = $_POST['zip'] ?? '';
$country = $_POST['country'] ?? '';
$resultData = [];
$msg = "";

// Country list for dropdown (basic example, ya ap API se bhi fetch kar sakte ho)
$countries = [
    "United States" => "United States",
    "CA" => "Canada",
    "GB" => "United Kingdom"
];

if ($zip && $country) {
    // DB check
    $stmt = $conn->prepare("SELECT * FROM search WHERE zip=? AND country=?");
    $stmt->bind_param("ss", $zip, $country);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // ZIP exists
        if (!empty($row['latitude']) && !empty($row['longitude'])) {
            $resultData[] = $row;
            $msg = "📍 From DB → Lat/Lng already exists";
        } else {
            // Fetch from Google API
            $apiUrl = "https://maps.googleapis.com/maps/api/geocode/json?components=postal_code:$zip|country:$country&key=$apiKey";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $response = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($response, true);

            print_r($result);
            if (isset($data['status']) && $data['status'] === "OK") {
                $lat = $data['results'][0]['geometry']['location']['lat'];
                $lng = $data['results'][0]['geometry']['location']['lng'];

                $stmtUpdate = $conn->prepare("UPDATE search SET latitude=?, longitude=? WHERE zip=? AND country=?");
                $stmtUpdate->bind_param("ddss", $lat, $lng, $zip, $country);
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
        $msg = "❌ ZIP is not here in selected country";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>ZIP Search with Country</title>
</head>
<body>
<h2>Search by ZIP and Country</h2>
<form method="POST">
    <select name="country" required>
        <option value="">--Select Country--</option>
        <?php foreach ($countries as $code => $name): ?>
            <option value="<?= $code ?>" <?= ($country==$code)?"selected":"" ?>><?= $name ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="zip" placeholder="Enter ZIP" value="<?= htmlspecialchars($zip) ?>" required>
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
                <td><?= $row['name'] ?></td>
                <td><?= $row['country'] ?></td>
                <td><?= $row['zip'] ?></td>
                <td><?= $row['address'] ?></td>
                <td><?= $row['latitude'] ?></td>
                <td><?= $row['longitude'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<p><?= $msg ?></p>
</body>
</html>
