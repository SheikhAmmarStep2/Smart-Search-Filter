<?php
include './config.php';

$msg = "";
if (isset($_POST['submit'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $country = $conn->real_escape_string($_POST['country']);
    $zip = $conn->real_escape_string($_POST['zip']);
    $address = $conn->real_escape_string($_POST['address']);

    $sql = "INSERT INTO search (name, country, zip, address) 
            VALUES ('$name', '$country', '$zip', '$address')";

    if ($conn->query($sql) === TRUE) {
        $msg = "✅ New entry added successfully!";
    } else {
        $msg = "❌ Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Entry</title>
</head>
<body>
    <h2>Add New Entry (Search Table)</h2>

    <?php if ($msg != ""): ?>
        <p><?= $msg; ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Country:</label><br>
        <input type="text" name="country" required><br><br>

        <label>ZIP:</label><br>
        <input type="text" name="zip" required><br><br>

        <label>Address:</label><br>
        <input type="text" name="address" required><br><br>

        <button type="submit" name="submit">Add Entry</button>
    </form>
</body>
</html>
