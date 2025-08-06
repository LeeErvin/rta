<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

$id = intval($_POST['id']);
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'] ?? null;
$recurrence_type = $_POST['recurrence_type'] ?? 'none';
$recurrence_end = $_POST['recurrence_end'] ?? null;

$stmt = $pdo->prepare("SELECT file_path FROM calendar_events WHERE id=?");
$stmt->execute([$id]);
$currentFile = $stmt->fetchColumn();

$file_path = $currentFile;
if (!empty($_FILES['file_path']['name'])) {
    $targetDir = __DIR__ . "/uploads/events/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $fileName = time() . "_" . basename($_FILES['file_path']['name']);
    $targetFile = $targetDir . $fileName;
    if (move_uploaded_file($_FILES['file_path']['tmp_name'], $targetFile)) {
        if ($currentFile && file_exists($targetDir . $currentFile)) unlink($targetDir . $currentFile);
        $file_path = $fileName;
    }
}

$stmt = $pdo->prepare("UPDATE calendar_events 
    SET title=?, description=?, file_path=?, event_date=?, event_time=?, recurrence_type=?, recurrence_end=? 
    WHERE id=?");
$stmt->execute([$title, $description, $file_path, $event_date, $event_time, $recurrence_type, $recurrence_end, $id]);

header("Location: admin.php#calendar");
exit;
