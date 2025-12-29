<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "Database connected successfully!\n\n";
    
    // Check users table
    $stmt = $conn->query('SELECT id, username, email, role, is_active, password FROM users LIMIT 10');
    $users = $stmt->fetchAll();
    echo "Users in database:\n";
    foreach ($users as $user) {
        echo "ID: {$user['id']}, Username: {$user['username']}, Role: {$user['role']}, Active: {$user['is_active']}\n";
        echo "   Password hash: " . substr($user['password'], 0, 30) . "...\n";
    }
    
    // Test password verify
    echo "\nTesting password verification:\n";
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $test_password = 'password123';
    $result = password_verify($test_password, $hash);
    echo "password_verify('password123', hash): " . ($result ? 'TRUE' : 'FALSE') . "\n";
    
    // Test with actual user from DB
    if (!empty($users)) {
        $firstUser = $users[0];
        $verifyResult = password_verify('password123', $firstUser['password']);
        echo "password_verify('password123', user[{$firstUser['username']}].password): " . ($verifyResult ? 'TRUE' : 'FALSE') . "\n";
    }
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
