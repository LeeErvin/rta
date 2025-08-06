<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $private_email = trim($_POST['private_email']);
    $work_email = trim($_POST['work_email']);
    $schoolsite = trim($_POST['schoolsite']);
    $is_member = intval($_POST['is_member']);
    $is_admin = intval($_POST['is_admin']);
    $password = trim($_POST['password']);

    if ($private_email === '' || $password === '') {
        echo json_encode(['success' => false]);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, private_email, work_email, schoolsite, is_member, is_admin, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$firstname, $lastname, $private_email, $work_email, $schoolsite, $is_member, $is_admin, $hash]);
    $id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'id' => $id,
        'firstname' => htmlspecialchars($firstname),
        'lastname' => htmlspecialchars($lastname),
        'private_email' => htmlspecialchars($private_email),
        'work_email' => htmlspecialchars($work_email),
        'schoolsite' => htmlspecialchars($schoolsite),
        'is_member' => $is_member,
        'is_admin' => $is_admin
    ]);
}
