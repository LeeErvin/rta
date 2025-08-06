<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();

$title = trim($_POST['title']);
$description = trim($_POST['description']);
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'] ?? null;
$recurrence_type = $_POST['recurrence_type'] ?? 'none';
$recurrence_end = $_POST['recurrence_end'] ?? null;

// NEW: Get recurrence weekday (null if not provided)
$recurrence_weekday = null;
if (isset($_POST['recurrence_weekday']) && !empty($_POST['recurrence_weekday'])) {
    $recurrence_weekday = $_POST['recurrence_weekday'];
}

$file_path = null;
if (!empty($_FILES['file_path']['name'])) {
    $targetDir = __DIR__ . "/uploads/events/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $fileName = time() . "_" . basename($_FILES['file_path']['name']);
    $targetFile = $targetDir . $fileName;
    if (move_uploaded_file($_FILES['file_path']['tmp_name'], $targetFile)) {
        $file_path = $fileName;
    }
}

// UPDATED: Add recurrence_weekday to INSERT
$stmt = $pdo->prepare("INSERT INTO calendar_events 
    (title, description, file_path, event_date, event_time, recurrence_type, recurrence_end, recurrence_weekday, users_id_createdby) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$title, $description, $file_path, $event_date, $event_time, $recurrence_type, $recurrence_end, $recurrence_weekday, $_SESSION['user_id']]);

header("Location: admin.php#calendar");
exit;
