<?php
// Test password hash
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

echo "Testing hash: $hash\n\n";
echo "password: " . (password_verify('password', $hash) ? 'MATCH' : 'NO') . "\n";
echo "password123: " . (password_verify('password123', $hash) ? 'MATCH' : 'NO') . "\n";
echo "Password123: " . (password_verify('Password123', $hash) ? 'MATCH' : 'NO') . "\n";

echo "\n--- Generate correct hash for password123 ---\n";
echo "New hash: " . password_hash('password123', PASSWORD_BCRYPT) . "\n";
