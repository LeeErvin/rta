<?php
require_once __DIR__ . "/includes/db.php";

// Define test users
$users = [
    [
        'private_email' => 'testmember@example.com',
        'work_email' => 'testmember@romoland.edu',
        'firstname' => 'firstnamemember',
        'lastname' => 'lastnamemember',
        'password' => '@TSDFlkj01!',  // Plaintext for now (will hash)
        'is_member' => 1,
        'is_admin' => 0
    ],
    [
        'private_email' => 'admin@example.com',
        'work_email' => 'admin@romoland.edu',
        'firstname' => 'firstnameadmin',
        'lastname' => 'lastnameadmin',
        'password' => '@ASDFlkj01!',
        'is_member' => 1,
        'is_admin' => 1
    ],
    [
        'private_email' => 'viewer@example.com',
        'work_email' => 'viewer@romoland.edu',
        'firstname' => 'firstnameviewer',
        'lastname' => 'lastnameviewer',
        'password' => '@VSDFlkj01!',
        'is_member' => 0,
        'is_admin' => 0
    ]
];

try {
    $stmt = $pdo->prepare("INSERT INTO users (private_email, work_email, firstname, lastname, password_hash, is_member, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($users as $user) {
        $hashed = password_hash($user['password'], PASSWORD_DEFAULT);
        $stmt->execute([$user['private_email'], $user['work_email'], $user['firstname'], $user['lastname'], $hashed, $user['is_member'], $user['is_admin']]);
        echo "Inserted: {$user['private_email']}<br>";
    }
    echo "<strong>All test users added successfully.</strong>";
} catch (PDOException $e) {
    echo "Error inserting users: " . $e->getMessage();
}
?>
