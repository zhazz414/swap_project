<?php
require_once __DIR__ . '/../config/config.php';

require 'config/config.php'; // connect to DB

// Array of users to insert
$users = [
    [
        'email' => 'ChrisLan@tp.edu.sg',
        'name' => 'Chris Lan',
        'role' => 'student',
        'password' => 'password123'
    ],
    [
        'email' => 'JacobLee@tp.edu.sg',
        'name' => 'Jacob Lee',
        'role' => 'supervisor',
        'password' => 'password123'
    ],
    [
        'email' => 'admin@tp.edu.sg',
        'name' => 'Admin User',
        'role' => 'admin',
        'password' => 'password123'
    ]
];

foreach ($users as $user) {
    // Check if user already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param('s', $user['email']);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows === 0) {
        // Hash the password
        $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);

        // Insert user (UPDATED columns)
        $stmt = $conn->prepare("
            INSERT INTO users (email, password_hash, name, role)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'ssss',
            $user['email'],
            $hashedPassword,
            $user['name'],
            $user['role']
        );
        $stmt->execute();

        echo "User {$user['email']} created successfully!<br>";
    } else {
        echo "User {$user['email']} already exists.<br>";
    }
}

echo "<br>All done!";
?>
