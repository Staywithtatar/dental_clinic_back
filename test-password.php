<?php
// Test password hash
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password: $password\n";
echo "Hash: $hash\n";

// Test verification
$stored_hash = '$2y$10$W.qIhFmHewf4yLfvVW1FZuIn8hC4aXVTjDp4BiaP.r/4J9WP/4azy';
$verify = password_verify($password, $stored_hash);
echo "Verification: " . ($verify ? 'true' : 'false') . "\n";

// Test with different passwords
$passwords = ['password123', 'admin123', '123456', 'head01'];
foreach ($passwords as $pwd) {
    $result = password_verify($pwd, $stored_hash);
    echo "Password '$pwd': " . ($result ? 'MATCH' : 'NO MATCH') . "\n";
}
?>
