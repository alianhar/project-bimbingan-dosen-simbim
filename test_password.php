<?php
// Test password hash

// Hash from SQL file
$sql_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

// Test password
$password = 'password123';

echo "SQL Hash: $sql_hash\n";
echo "Password to test: $password\n\n";

// Verify with the SQL hash
$result1 = password_verify($password, $sql_hash);
echo "password_verify('password123', sql_hash): " . ($result1 ? 'TRUE' : 'FALSE') . "\n";

// Test with 'password' (Laravel's default)
$result2 = password_verify('password', $sql_hash);
echo "password_verify('password', sql_hash): " . ($result2 ? 'TRUE' : 'FALSE') . "\n";

// Generate new hash for password123
$new_hash = password_hash('password123', PASSWORD_BCRYPT);
echo "\nNew hash for 'password123': $new_hash\n";

// Verify new hash
$result3 = password_verify('password123', $new_hash);
echo "password_verify('password123', new_hash): " . ($result3 ? 'TRUE' : 'FALSE') . "\n";
