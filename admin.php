<?php
require_once __DIR__ . "/includes/auth.php";
requireAdmin();
require_once __DIR__ . "/includes/header.php";

// Handle new newsletter upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_newsletter'])) {
    $category_id = intval($_POST['category_id']);
    $start_date = $_POST['start_date'] ?: date('Y-m-d');
    $visibility = $_POST['visibility'] ?? 'ALL';

    if (!empty($_FILES['newsletter_pdf']['name'])) {
        $targetDir = __DIR__ . "/uploads/newsletters/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $fileName = time() . "_" . basename($_FILES['newsletter_pdf']['name']);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['newsletter_pdf']['tmp_name'], $targetFile)) {
            $stmt = $pdo->prepare("INSERT INTO newsletters (category_id, file_path, start_date, visibility) VALUES (?, ?, ?, ?)");
            $stmt->execute([$category_id, $fileName, $start_date, $visibility]);
            echo "<div class='alert alert-success'>Newsletter uploaded successfully.</div>";
        } else {
            echo "<div class='alert alert-danger'>Failed to upload file.</div>";
        }
    }
}

// Handle delete newsletter
if (isset($_GET['delete_newsletter'])) {
    $id = intval($_GET['delete_newsletter']);
    $stmt = $pdo->prepare("SELECT file_path FROM newsletters WHERE id=?");
    $stmt->execute([$id]);
    $file = $stmt->fetchColumn();
    if ($file && file_exists(__DIR__ . "/uploads/newsletters/" . $file)) {
        unlink(__DIR__ . "/uploads/newsletters/" . $file);
    }
    $pdo->prepare("DELETE FROM newsletters WHERE id=?")->execute([$id]);
    echo "<div class='alert alert-info'>Newsletter deleted.</div>";
}

// Handle category delete
if (isset($_GET['delete_category'])) {
    $id = intval($_GET['delete_category']);
    $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
    echo "<div class='alert alert-info'>Category deleted.</div>";
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY sorting, name")->fetchAll();

// Fetch newsletters
$newsletters = $pdo->query("SELECT n.*, c.name AS category_name 
    FROM newsletters n 
    JOIN categories c ON n.category_id=c.id 
    ORDER BY n.start_date DESC")->fetchAll();

// Fetch members
$members = $pdo->query("
    SELECT 
        id,
        COALESCE(private_email, '') AS private_email,
        COALESCE(work_email, '') AS work_email,
        COALESCE(firstname, '') AS firstname,
        COALESCE(lastname, '') AS lastname,
        COALESCE(schoolsite, '') AS schoolsite,
        is_member,
        is_admin
    FROM users
    ORDER BY lastname, firstname
")->fetchAll();

// Fetch schools
$schoolsites = $pdo->query("SELECT * FROM schoolsites WHERE is_active=1 ORDER BY sorting, name")->fetchAll();

// Fetch calendar events
$events = $pdo->query("
    SELECT 
        id,
        title,
        description,
        file_path,
        event_date,
        event_time,
        COALESCE(recurrence_type, '') AS recurrence_type,
        COALESCE(recurrence_end, '') AS recurrence_end,
        COALESCE(recurrence_weekday, '') AS recurrence_weekday,
        users_id_createdby
    FROM calendar_events
    ORDER BY event_date, event_time
")->fetchAll();
?>

<h2>Admin Panel</h2>

<!-- Tabs -->
<ul class="nav nav-tabs" id="adminTabs" role="tablist">
  <li class="nav-item">
    <button class="nav-link active" id="newsletters-tab" data-bs-toggle="tab" data-bs-target="#newsletters" type="button" role="tab">Newsletters</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab">Categories</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" id="members-tab" data-bs-toggle="tab" data-bs-target="#members" type="button" role="tab">Members</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar" type="button" role="tab">Calendar</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" id="schools-tab" data-bs-toggle="tab" data-bs-target="#schools" type="button" role="tab">School Sites</button>
  </li>
</ul>

<div class="tab-content mt-3">

    <!-- NEWSLETTERS TAB -->
    <div class="tab-pane fade show active" id="newsletters" role="tabpanel">
        <h4>Upload New Newsletter</h4>
        <form method="post" enctype="multipart/form-data" class="mb-4">
            <div class="mb-3">
                <label>Category</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <?php if ($cat['is_active']): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="mb-3">
                <label>Visibility</label>
                <select name="visibility" class="form-select">
                    <option value="ALL">All Members</option>
                    <option value="ADMINS">Admins Only</option>
                </select>
            </div>
            <div class="mb-3">
                <label>PDF File</label>
                <input type="file" name="newsletter_pdf" class="form-control" accept="application/pdf" required>
            </div>
            <button type="submit" name="upload_newsletter" class="btn btn-primary">Upload</button>
        </form>

        <h4>Existing Newsletters</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>File</th>
                    <th>Start Date</th>
                    <th>Visibility</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($newsletters as $n): ?>
                <tr>
                    <td><?= htmlspecialchars($n['category_name']) ?></td>
                    <td><a href="uploads/newsletters/<?= htmlspecialchars($n['file_path']) ?>" target="_blank"><?= htmlspecialchars($n['file_path']) ?></a></td>
                    <td><?= htmlspecialchars($n['start_date']) ?></td>
                    <td><?= htmlspecialchars($n['visibility']) ?></td>
                    <td><a href="admin.php?delete_newsletter=<?= $n['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this newsletter?')">Delete</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CATEGORIES TAB -->
    <div class="tab-pane fade" id="categories" role="tabpanel">
        <h4>Manage Categories</h4>
        <table class="table table-bordered" id="categories-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Sort</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <!-- Add new category row -->
                <tr id="new-category-row">
                    <td><input type="text" id="new-name" class="form-control" placeholder="New category name"></td>
                    <td><input type="number" id="new-sorting" class="form-control" value="0"></td>
                    <td><input type="checkbox" id="new-active" checked></td>
                    <td><button id="add-category-btn" class="btn btn-sm btn-success">Add</button></td>
                </tr>
                <!-- Existing categories -->
                <?php foreach ($categories as $cat): ?>
                    <tr data-id="<?= $cat['id'] ?>">
                        <td contenteditable="true" class="editable" data-field="name"><?= htmlspecialchars($cat['name']) ?></td>
                        <td contenteditable="true" class="editable" data-field="sorting"><?= $cat['sorting'] ?></td>
                        <td>
                            <input type="checkbox" class="toggle-active" data-field="is_active" <?= $cat['is_active'] ? 'checked' : '' ?>>
                        </td>
                        <td>
                            <a href="admin.php?delete_category=<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CALENDAR TAB -->
    <div class="tab-pane fade" id="calendar" role="tabpanel">
        <h4>Manage Calendar Events</h4>
        <form method="post" action="add_event.php" enctype="multipart/form-data" class="mb-4">
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <input type="text" name="title" class="form-control" placeholder="Event Title" required>
                </div>
                <div class="col-md-4">
                    <input type="date" name="event_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <input type="time" name="event_time" class="form-control">
                </div>
            </div>
            <div class="mb-2">
                <textarea name="description" class="form-control" placeholder="Event Description"></textarea>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <label>Recurrence Type</label>
                    <select name="recurrence_type" id="recurrenceType" class="form-select">
                        <option value="none">No Recurrence</option>
                        <option value="monthly date">Monthly (Same Date)</option>
                        <option value="monthly 1st day of week">Monthly (1st Weekday)</option>
                        <option value="monthly 2nd day of week">Monthly (2nd Weekday)</option>
                        <option value="monthly 3rd day of week">Monthly (3rd Weekday)</option>
                        <option value="monthly 4th day of week">Monthly (4th Weekday)</option>
                        <option value="monthly 5th day of week">Monthly (5th Weekday)</option>
                        <option value="monthly last day of week">Monthly (Last Weekday)</option>
                    </select>
                </div>
                <div class="col-md-4 recurrence-weekday d-none">
                    <label>Recurrence Weekday</label>
                    <select name="recurrence_weekday" class="form-select">
                        <option value="">Select Day</option>
                        <option value="Sunday">Sunday</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Recurrence End</label>
                    <input type="date" name="recurrence_end" class="form-control" title="Date when recurrence should stop">
                </div>
            </div>
            <div class="mb-2">
                <input type="file" name="file_path" class="form-control" accept="application/pdf">
            </div>
            <button type="submit" class="btn btn-primary">Add Event</button>
        </form>

        <h4>Existing Events</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Recurrence</th>
                    <th>PDF</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $e): ?>
                <tr>
                    <td><?= htmlspecialchars($e['title']) ?></td>
                    <td><?= htmlspecialchars($e['event_date']) ?></td>
                    <td><?= htmlspecialchars($e['event_time']) ?></td>
                    <td>
                        <?php
                            $recType = htmlspecialchars($e['recurrence_type']);
                            echo $recType;

                            // Append weekday if recurrence is "monthly Xth day of week" type
                            if (strpos($recType, 'monthly') === 0 && strpos($recType, 'day of week') !== false && $e['recurrence_weekday'] !== '') {
                                echo " (" . htmlspecialchars($e['recurrence_weekday']) . ")";
                            }
                        ?>
                    </td>
                    <td>
                        <?php if ($e['file_path']): ?>
                            <a href="uploads/events/<?= htmlspecialchars($e['file_path']) ?>" target="_blank">View PDF</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="delete_event.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this event?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- SCHOOLS TAB -->
    <div class="tab-pane fade" id="schools" role="tabpanel">
        <h4>Manage School Sites</h4>
        <div class="alert alert-info">
            <strong>Note:</strong> Any changes here (adding, editing, or removing schools) will only update the dropdown in the Members tab after reloading the page.
        </div>
        <table class="table table-bordered" id="schools-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Sort</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <!-- Add new school row -->
                <tr id="new-school-row">
                    <td><input type="text" id="new-school-name" class="form-control" placeholder="School name"></td>
                    <td><input type="number" id="new-school-sorting" class="form-control" value="0"></td>
                    <td><input type="checkbox" id="new-school-active" checked></td>
                    <td><button id="add-school-btn" class="btn btn-sm btn-success">Add</button></td>
                </tr>
                <!-- Existing schools -->
                <?php foreach ($schoolsites as $s): ?>
                    <tr data-id="<?= $s['id'] ?>">
                        <td contenteditable="true" class="s-editable" data-field="name"><?= htmlspecialchars($s['name']) ?></td>
                        <td contenteditable="true" class="s-editable" data-field="sorting"><?= $s['sorting'] ?></td>
                        <td><input type="checkbox" class="s-toggle" data-field="is_active" <?= $s['is_active'] ? 'checked' : '' ?>></td>
                        <td><a href="delete_school.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this school?')">Delete</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- MEMBERS TAB -->
    <div class="tab-pane fade" id="members" role="tabpanel">
        <h4>Manage Members</h4>
        <table class="table table-bordered" id="members-table">
            <thead>
                <tr>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Private Email</th>
                    <th>Work Email</th>
                    <th>School Site</th>
                    <th>Member</th>
                    <th>Admin</th>
                    <th>Reset Password</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <!-- Add new member row -->
                <tr id="new-member-row">
                    <td><input type="text" id="new-firstname" class="form-control" placeholder="First"></td>
                    <td><input type="text" id="new-lastname" class="form-control" placeholder="Last"></td>
                    <td><input type="email" id="new-private-email" class="form-control" placeholder="Private Email"></td>
                    <td><input type="email" id="new-work-email" class="form-control" placeholder="Work Email"></td>
                    <td>
                        <select id="new-schoolsite" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($schoolsites as $s): ?>
                                <option value="<?= htmlspecialchars($s['name']) ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="checkbox" id="new-is-member"></td>
                    <td><input type="checkbox" id="new-is-admin"></td>
                    <td><input type="password" id="new-password" class="form-control" placeholder="Temp Password"></td>
                    <td><button id="add-member-btn" class="btn btn-sm btn-success">Add</button></td>
                </tr>
                <!-- Existing members -->
                <?php foreach ($members as $m): ?>
                <tr data-id="<?= $m['id'] ?>">
                    <td contenteditable="true" class="m-editable" data-field="firstname"><?= htmlspecialchars($m['firstname']) ?></td>
                    <td contenteditable="true" class="m-editable" data-field="lastname"><?= htmlspecialchars($m['lastname']) ?></td>
                    <td contenteditable="true" class="m-editable" data-field="private_email"><?= htmlspecialchars($m['private_email']) ?></td>
                    <td contenteditable="true" class="m-editable" data-field="work_email"><?= htmlspecialchars($m['work_email']) ?></td>
                    <td>
                        <select class="form-select m-select" data-field="schoolsite">
                            <option value="">-- Select --</option>
                            <?php foreach ($schoolsites as $s): ?>
                                <option value="<?= htmlspecialchars($s['name']) ?>" <?= $m['schoolsite'] === $s['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="checkbox" class="m-toggle" data-field="is_member" <?= $m['is_member'] ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" class="m-toggle" data-field="is_admin" <?= $m['is_admin'] ? 'checked' : '' ?>></td>
                    <td><button class="btn btn-sm btn-warning reset-password-btn">Reset</button></td>
                    <td><a href="delete_member.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this member?')">Delete</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div> <!-- closes .tab-content -->

<script>
// Show weekday selector if type includes "day of week"
document.getElementById('recurrenceType').addEventListener('change', function() {
    document.querySelector('.recurrence-weekday').classList.toggle('d-none', !this.value.includes('day of week'));
});

// Populate Edit Modal
document.querySelectorAll('.edit-event-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editEventId').value = btn.dataset.id;
        document.getElementById('editEventTitle').value = btn.dataset.title;
        document.getElementById('editEventDescription').value = btn.dataset.description;
        document.getElementById('editEventDate').value = btn.dataset.date;
        document.getElementById('editEventTime').value = btn.dataset.time;
        document.getElementById('editRecurrenceType').value = btn.dataset.recurrence;
        document.getElementById('editRecurrenceNth').value = btn.dataset.recurrencenth;
        document.getElementById('editRecurrenceWeekday').value = btn.dataset.recurrenceweekday;
        document.getElementById('editRecurrenceEnd').value = btn.dataset.recurrenceend;
        new bootstrap.Modal(document.getElementById('editEventModal')).show();
    });
});
</script>

<script>
// Save inline edits
function saveCategoryField(id, field, value) {
    fetch('update_category.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `id=${encodeURIComponent(id)}&field=${encodeURIComponent(field)}&value=${encodeURIComponent(value)}`
    })
    .then(res => res.text())
    .then(data => console.log('Save result:', data))
    .catch(err => console.error('Save error:', err));
}

// Rebind events for new rows
function bindEditableEvents(row) {
    row.querySelectorAll('.editable').forEach(cell => {
        cell.addEventListener('blur', function () {
            const id = row.dataset.id;
            const field = this.dataset.field;
            const value = this.innerText.trim();
            saveCategoryField(id, field, value);
        });
    });
    row.querySelectorAll('.toggle-active').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const id = row.dataset.id;
            const field = this.dataset.field;
            const value = this.checked ? 1 : 0;
            saveCategoryField(id, field, value);
        });
    });
}

// Attach inline editing to existing rows
document.querySelectorAll('#categories-table tbody tr[data-id]').forEach(row => bindEditableEvents(row));

// Add new category
document.getElementById('add-category-btn').addEventListener('click', function () {
    const name = document.getElementById('new-name').value.trim();
    const sorting = document.getElementById('new-sorting').value;
    const active = document.getElementById('new-active').checked ? 1 : 0;

    if (!name) {
        alert("Please enter a category name.");
        return;
    }

    fetch('add_category.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `name=${encodeURIComponent(name)}&sorting=${encodeURIComponent(sorting)}&is_active=${active}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const tbody = document.querySelector('#categories-table tbody');
            const newRow = document.createElement('tr');
            newRow.setAttribute('data-id', data.id);
            newRow.innerHTML = `
                <td contenteditable="true" class="editable" data-field="name">${data.name}</td>
                <td contenteditable="true" class="editable" data-field="sorting">${data.sorting}</td>
                <td><input type="checkbox" class="toggle-active" data-field="is_active" ${data.is_active ? 'checked' : ''}></td>
                <td><a href="admin.php?delete_category=${data.id}" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?')">Delete</a></td>
            `;
            tbody.appendChild(newRow);

            document.getElementById('new-name').value = '';
            document.getElementById('new-sorting').value = 0;
            document.getElementById('new-active').checked = true;

            bindEditableEvents(newRow);
        } else {
            alert("Error adding category.");
        }
    })
    .catch(err => console.error('Error adding category:', err));
});

// Save schoolsite field
function saveSchoolField(id, field, value) {
    fetch('update_school.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `id=${encodeURIComponent(id)}&field=${encodeURIComponent(field)}&value=${encodeURIComponent(value)}`
    }).then(res => res.text()).then(console.log).catch(console.error);
}

// Bind school events
function bindSchoolEvents(row) {
    row.querySelectorAll('.s-editable').forEach(cell => {
        cell.addEventListener('blur', function () {
            const id = row.dataset.id;
            const field = this.dataset.field;
            const value = this.innerText.trim();
            saveSchoolField(id, field, value);
        });
    });
    row.querySelectorAll('.s-toggle').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const id = row.dataset.id;
            const field = this.dataset.field;
            const value = this.checked ? 1 : 0;
            saveSchoolField(id, field, value);
        });
    });
}

// Attach to existing rows
document.querySelectorAll('#schools-table tbody tr[data-id]').forEach(row => bindSchoolEvents(row));

// Add new school
document.getElementById('add-school-btn').addEventListener('click', function () {
    const name = document.getElementById('new-school-name').value.trim();
    const sorting = document.getElementById('new-school-sorting').value;
    const active = document.getElementById('new-school-active').checked ? 1 : 0;

    if (!name) {
        alert("Please enter a school name.");
        return;
    }

    fetch('add_school.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `name=${encodeURIComponent(name)}&sorting=${encodeURIComponent(sorting)}&is_active=${active}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const tbody = document.querySelector('#schools-table tbody');
            const newRow = document.createElement('tr');
            newRow.setAttribute('data-id', data.id);
            newRow.innerHTML = `
                <td contenteditable="true" class="s-editable" data-field="name">${data.name}</td>
                <td contenteditable="true" class="s-editable" data-field="sorting">${data.sorting}</td>
                <td><input type="checkbox" class="s-toggle" data-field="is_active" ${data.is_active ? 'checked' : ''}></td>
                <td><a href="delete_school.php?id=${data.id}" class="btn btn-sm btn-danger" onclick="return confirm('Delete this school?')">Delete</a></td>
            `;
            tbody.appendChild(newRow);
            document.getElementById('new-school-name').value = '';
            document.getElementById('new-school-sorting').value = 0;
            document.getElementById('new-school-active').checked = true;
            bindSchoolEvents(newRow);
        } else {
            alert("Error adding school.");
        }
    });
});

</script>
<script>
// Save member field
function saveMemberField(id, field, value) {
    fetch('update_member.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `id=${encodeURIComponent(id)}&field=${encodeURIComponent(field)}&value=${encodeURIComponent(value)}`
    })
    .then(res => res.text())
    .then(data => console.log('Save result:', data))
    .catch(err => console.error('Save error:', err));
}

// Attach contenteditable field blur
document.querySelectorAll('.m-editable').forEach(cell => {
    cell.addEventListener('blur', function () {
        const row = this.closest('tr');
        const id = row.dataset.id;
        const field = this.dataset.field;
        const value = this.innerText.trim();
        saveMemberField(id, field, value);
    });
});

// Attach select change for school site
document.querySelectorAll('.m-select').forEach(select => {
    select.addEventListener('change', function () {
        const row = this.closest('tr');
        const id = row.dataset.id;
        const field = this.dataset.field;
        const value = this.value;
        saveMemberField(id, field, value);
    });
});

// Attach checkbox toggle for member/admin
document.querySelectorAll('.m-toggle').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
        const row = this.closest('tr');
        const id = row.dataset.id;
        const field = this.dataset.field;
        const value = this.checked ? 1 : 0;
        saveMemberField(id, field, value);
    });
});

// Add new member
document.getElementById('add-member-btn').addEventListener('click', function () {
    const firstname = document.getElementById('new-firstname').value.trim();
    const lastname = document.getElementById('new-lastname').value.trim();
    const privateEmail = document.getElementById('new-private-email').value.trim();
    const workEmail = document.getElementById('new-work-email').value.trim();
    const schoolsite = document.getElementById('new-schoolsite').value.trim();
    const isMember = document.getElementById('new-is-member').checked ? 1 : 0;
    const isAdmin = document.getElementById('new-is-admin').checked ? 1 : 0;
    const password = document.getElementById('new-password').value.trim();

    if (!firstname || !lastname || !privateEmail || !password) {
        alert("Please fill in First Name, Last Name, Private Email, and Password.");
        return;
    }

    fetch('add_member.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `firstname=${encodeURIComponent(firstname)}&lastname=${encodeURIComponent(lastname)}&private_email=${encodeURIComponent(privateEmail)}&work_email=${encodeURIComponent(workEmail)}&schoolsite=${encodeURIComponent(schoolsite)}&is_member=${isMember}&is_admin=${isAdmin}&password=${encodeURIComponent(password)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("Member added successfully. Reload to see updates.");
            // Optionally: auto-refresh or append new row
        } else {
            alert("Error adding member: " + data.message);
        }
    })
    .catch(err => console.error('Error adding member:', err));
});
</script>
<script>
// Save last selected tab
document.querySelectorAll('#adminTabs button[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('shown.bs.tab', function (e) {
        localStorage.setItem('activeAdminTab', e.target.dataset.bsTarget);
    });
});

// Restore last selected tab
document.addEventListener('DOMContentLoaded', () => {
    const activeTab = localStorage.getItem('activeAdminTab');
    if (activeTab) {
        const tab = document.querySelector(`#adminTabs button[data-bs-target="${activeTab}"]`);
        if (tab) new bootstrap.Tab(tab).show();
    }
});
</script>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
