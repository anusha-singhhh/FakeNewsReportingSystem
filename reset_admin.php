<?php
require_once 'includes/config.php';

$new_password = 'admin123'; // Choose a simple password
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$sql = "UPDATE users SET password = ? WHERE username = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed);

if ($stmt->execute()) {
    echo "Admin password reset successfully!<br>";
    echo "New password: <strong>$new_password</strong><br>";
    echo "Hash: $hashed";
} else {
    echo "Error: " . $conn->error;
}
?>