<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT file_path FROM calendar_events WHERE id=?");
$stmt->execute([$id]);
$file = $stmt->fetchColumn();
if ($file && file_exists(__DIR__ . "/uploads/events/" . $file)) {
    unlink(__DIR__ . "/uploads/events/" . $file);
}
$pdo->prepare("DELETE FROM calendar_events WHERE id=?")->execute([$id]);

header("Location: admin.php#calendar");
exit;
