<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    $value = $_POST['value'];
    $allowed = ['name', 'sorting', 'is_active'];
    if (!in_array($field, $allowed)) { http_response_code(400); exit("Invalid field"); }
    $stmt = $pdo->prepare("UPDATE schoolsites SET $field=? WHERE id=?");
    $stmt->execute([$value, $id]);
    echo "OK";
}
