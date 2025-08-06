<?php
require_once __DIR__ . "/includes/auth.php";
requireMember();
require_once __DIR__ . "/includes/header.php";

// Get all active categories
$categories = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sorting, name")->fetchAll(PDO::FETCH_ASSOC);

// Get latest newsletter per category (Current Information)
$current_newsletters = [];
foreach ($categories as $cat) {
    $sql = "SELECT * FROM newsletters 
            WHERE category_id=? 
              AND start_date <= CURDATE() 
              AND (visibility='ALL' OR (visibility='ADMINS' AND ?=1))
            ORDER BY start_date DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cat['id'], $_SESSION['is_admin'] ? 1 : 0]);
    $current = $stmt->fetch();
    if ($current) {
        $current_newsletters[] = [
            'category' => $cat['name'],
            'file_path' => $current['file_path'],
            'start_date' => $current['start_date']
        ];
    }
}

// Handle Past Newsletter dropdown
$selected_category = isset($_GET['category']) ? intval($_GET['category']) : 0;
$past_newsletters = [];
if ($selected_category > 0) {
    $sql = "SELECT n.*, c.name AS category_name 
            FROM newsletters n 
            JOIN categories c ON n.category_id=c.id
            WHERE n.category_id=? 
              AND start_date <= CURDATE()
              AND (visibility='ALL' OR (visibility='ADMINS' AND ?=1))
            ORDER BY start_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$selected_category, $_SESSION['is_admin'] ? 1 : 0]);
    $past_newsletters = $stmt->fetchAll();
}
?>

<h2>Newsletters</h2>

<!-- Current Information -->
<h4>Current Information</h4>
<?php if (count($current_newsletters) > 0): ?>
    <ul class="list-group mb-4">
        <?php foreach ($current_newsletters as $n): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
    <embed src="uploads/newsletters/<?= htmlspecialchars($n['file_path']) ?>#page=1&view=FitH" type="application/pdf" width="100" height="130" class="me-3">
    <div>
        <strong><?= htmlspecialchars($n['category']) ?></strong><br>
        <small><?= htmlspecialchars(date('M d, Y', strtotime($n['start_date']))) ?></small><br>
        <a href="uploads/newsletters/<?= htmlspecialchars($n['file_path']) ?>" target="_blank" class="btn btn-sm btn-primary mt-2">View PDF</a>
    </div>
</div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p><em>No current newsletters available.</em></p>
<?php endif; ?>

<!-- Past Newsletters -->
<h4>Past Newsletters</h4>
<form method="get" class="mb-3">
    <label for="category" class="form-label">Select Category:</label>
    <select id="category" name="category" class="form-select" onchange="this.form.submit()">
        <option value="">-- Choose a category --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $selected_category == $cat['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($selected_category > 0): ?>
    <?php if (count($past_newsletters) > 0): ?>
        <ul class="list-group">
            <?php foreach ($past_newsletters as $n): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars(date('M d, Y', strtotime($n['start_date']))) ?>
                    <a href="uploads/newsletters/<?= htmlspecialchars($n['file_path']) ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p><em>No past newsletters for this category.</em></p>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
