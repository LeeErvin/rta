<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $sorting = intval($_POST['sorting']);
    $is_active = intval($_POST['is_active']);

    if ($name === '') {
        echo json_encode(['success' => false]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO categories (name, sorting, is_active) VALUES (?, ?, ?)");
    $stmt->execute([$name, $sorting, $is_active]);
    $id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'id' => $id,
        'name' => $name, // Raw for dropdown
        'name_html' => htmlspecialchars($name), // Safe for inline cell
        'sorting' => $sorting,
        'is_active' => $is_active
    ]);
} else {
    echo json_encode(['success' => false]);
}
