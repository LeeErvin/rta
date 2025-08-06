<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    $value = $_POST['value'];

    $allowed = ['name', 'sorting', 'is_active'];
    if (!in_array($field, $allowed)) {
        http_response_code(400);
        echo "Invalid field";
        exit;
    }

    $stmt = $pdo->prepare("UPDATE categories SET $field=? WHERE id=?");
    $stmt->execute([$value, $id]);

    echo "OK";
} else {
    http_response_code(405);
    echo "Method Not Allowed";
}
