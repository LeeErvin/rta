<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    $value = $_POST['value'];

    $allowed = ['private_email', 'work_email', 'firstname', 'lastname', 'schoolsite', 'is_member', 'is_admin', 'password_hash'];
    if (!in_array($field, $allowed)) {
        http_response_code(400);
        echo "Invalid field";
        exit;
    }

    if ($field === 'password_hash') {
        $value = password_hash($value, PASSWORD_DEFAULT);
    }

    $stmt = $pdo->prepare("UPDATE users SET $field=? WHERE id=?");
    $stmt->execute([$value, $id]);
    echo "OK";
}
