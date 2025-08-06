<?php
require_once __DIR__ . "/includes/auth.php"; 
require_once __DIR__ . "/includes/header.php";

$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDayOfMonth = strtotime("$year-$month-01");
$daysInMonth = date('t', $firstDayOfMonth);
$startWeekDay = date('w', $firstDayOfMonth);

// Define start/end for current month
$startDate = date('Y-m-01', $firstDayOfMonth);
$endDate = date('Y-m-t', $firstDayOfMonth);

// Fetch events
$stmt = $pdo->prepare("SELECT 
    ce.id,
    ce.title,
    ce.description,
    ce.file_path,
    ce.event_time,
    ce.users_id_createdby,
    ce.recurrence_type,
    CASE 
        -- Handle 'none' recurrence type - only show if event_date falls within a calendar month
        WHEN ce.recurrence_type = 'none' THEN ce.event_date
        
        -- Handle 'monthly date' recurrence type - same day of month
        WHEN ce.recurrence_type = 'monthly date' THEN 
            DATE(CONCAT(YEAR(c.monthstart), '-', MONTH(c.monthstart), '-', DAY(ce.event_date)))
        
        -- Handle weekly recurrence patterns
        WHEN ce.recurrence_type LIKE 'monthly % day of week' THEN
            CASE ce.recurrence_type
                WHEN 'monthly 1st day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 DAY)
                        
                WHEN 'monthly 2nd day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 7 DAY)
                        
                WHEN 'monthly 3rd day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 14 DAY)
                        
                WHEN 'monthly 4th day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 21 DAY)
                        
                WHEN 'monthly 5th day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 28 DAY)
                        
                WHEN 'monthly last day of week' THEN
                    -- Calculate last occurrence of weekday in the month
                    DATE_SUB(
                        DATE_ADD(c.monthstart, INTERVAL 1 MONTH),
                        INTERVAL (WEEKDAY(DATE_SUB(DATE_ADD(c.monthstart, INTERVAL 1 MONTH), INTERVAL 1 DAY)) + 1 + 
                                 7 - CASE ce.recurrence_weekday 
                                     WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                                     WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                                 END) % 7 + 1 DAY)
            END
    END as calculated_date
    
FROM calendar_events ce
CROSS JOIN calendar c
WHERE 
    -- Only include events that should occur in this month
    CASE 
        -- 'none' type: only if the original event_date is in this calendar month
        WHEN ce.recurrence_type = 'none' THEN 
            (ce.event_date >= c.monthstart AND ce.event_date < DATE_ADD(c.monthstart, INTERVAL 1 MONTH))
            
        -- Recurring events: must start on or before this month and not end before this month
        ELSE 
            (ce.event_date <= LAST_DAY(c.monthstart)) 
            AND (ce.recurrence_end = '0000-00-00' OR ce.recurrence_end >= c.monthstart)
    END
    
    -- Additional validation for monthly date recurrence to ensure the day exists in target month
    AND (ce.recurrence_type != 'monthly date' 
         OR DAY(ce.event_date) <= DAY(LAST_DAY(c.monthstart)))
    
    -- Additional validation for weekly recurrence to ensure calculated date is within the target month
    AND (ce.recurrence_type NOT LIKE 'monthly % day of week'
         OR (CASE ce.recurrence_type
                WHEN 'monthly 1st day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 DAY) < DATE_ADD(c.monthstart, INTERVAL 1 MONTH)
                        
                WHEN 'monthly 2nd day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 7 DAY) < DATE_ADD(c.monthstart, INTERVAL 1 MONTH)
                        
                WHEN 'monthly 3rd day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 14 DAY) < DATE_ADD(c.monthstart, INTERVAL 1 MONTH)
                        
                WHEN 'monthly 4th day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 21 DAY) < DATE_ADD(c.monthstart, INTERVAL 1 MONTH)
                        
                WHEN 'monthly 5th day of week' THEN
                    DATE_ADD(c.monthstart, 
                        INTERVAL (7 + CASE ce.recurrence_weekday 
                            WHEN 'Sunday' THEN 0 WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 
                            WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6
                        END - WEEKDAY(c.monthstart) - 1) % 7 + 28 DAY) < DATE_ADD(c.monthstart, INTERVAL 1 MONTH)
                        
                ELSE TRUE  -- For 'last day of week', always valid if it exists
            END))
HAVING calculated_date BETWEEN :startDate AND :endDate
ORDER BY calculated_date, ce.title;");
$stmt->execute([':startDate' => $startDate, ':endDate' => $endDate]);
$allEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize events by date
$eventsByDate = [];
foreach ($allEvents as $e) {
    $dateKey = $e['calculated_date'];
    $eventsByDate[$dateKey][] = $e;
}
?>
<h2>Calendar</h2>
<div class="d-flex justify-content-between mb-3 flex-wrap">
    <a class="btn btn-outline-secondary mb-2" href="?month=<?= $month == 1 ? 12 : $month-1 ?>&year=<?= $month == 1 ? $year-1 : $year ?>">Previous</a>
    <h3 class="mb-2"><?= date('F Y', $firstDayOfMonth) ?></h3>
    <a class="btn btn-outline-secondary mb-2" href="?month=<?= $month == 12 ? 1 : $month+1 ?>&year=<?= $month == 12 ? $year+1 : $year ?>">Next</a>
</div>

<div class="table-responsive">
<table class="table table-bordered calendar text-center align-middle">
    <thead class="table-light">
        <tr>
            <th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $day = 1;
        for ($row = 0; $row < 6; $row++) {
            echo "<tr>";
            for ($col = 0; $col < 7; $col++) {
                if ($row == 0 && $col < $startWeekDay) {
                    echo "<td class='bg-light'></td>";
                } elseif ($day > $daysInMonth) {
                    echo "<td class='bg-light'></td>";
                } else {
                    $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $day);
                    $hasEvents = !empty($eventsByDate[$dateStr]);
                    $isToday = ($dateStr === date('Y-m-d'));
                    $cellClasses = [];
                    if ($hasEvents) $cellClasses[] = "bg-light";
                    if ($isToday) $cellClasses[] = "border border-primary";
                    echo "<td class='p-1 " . implode(' ', $cellClasses) . "' style='min-width:100px;'>";
                    echo "<div class='fw-bold'>$day</div>";
                    if ($hasEvents) {
                        echo "<div class='mt-1'>";
                        foreach ($eventsByDate[$dateStr] as $ev) {
                            $formattedTime = $ev['event_time'] ? date("g:i A", strtotime($ev['event_time'])) : '';
                            $pdfIcon = $ev['file_path'] ? " <i class='bi bi-file-earmark-pdf-fill text-danger'></i>" : "";
                            echo "<div class='small text-truncate'>
                                    <a href='#' class='event-link d-block' 
                                        data-title='" . htmlspecialchars($ev['title']) . "' 
                                        data-description='" . htmlspecialchars($ev['description']) . "' 
                                        data-time='" . htmlspecialchars($formattedTime) . "' 
                                        data-file='" . ($ev['file_path'] ? "uploads/events/".htmlspecialchars($ev['file_path']) : "") . "' 
                                        data-date='" . htmlspecialchars($dateStr) . "'>" 
                                        . htmlspecialchars($ev['title']) . ($formattedTime ? " ($formattedTime)" : "") . $pdfIcon . "</a>
                                  </div>";
                        }
                        echo "</div>";
                    }
                    echo "</td>";
                    $day++;
                }
            }
            echo "</tr>";
            if ($day > $daysInMonth) break;
        }
        ?>
    </tbody>
</table>
</div>

<!-- Modal -->
<div class="modal fade" id="eventModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="eventModalTitle"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p id="eventModalDate"></p>
        <p id="eventModalDescription"></p>
        <p><a href="#" id="eventModalPDF" target="_blank" class="btn btn-outline-primary d-none">View PDF</a></p>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.event-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('eventModalTitle').innerText = this.dataset.title;
        document.getElementById('eventModalDate').innerText = "Date: " + this.dataset.date + (this.dataset.time ? " at " + this.dataset.time : "");
        document.getElementById('eventModalDescription').innerText = this.dataset.description || "No description.";
        const pdfLink = document.getElementById('eventModalPDF');
        if (this.dataset.file) {
            pdfLink.href = this.dataset.file;
            pdfLink.classList.remove('d-none');
        } else {
            pdfLink.classList.add('d-none');
        }
        new bootstrap.Modal(document.getElementById('eventModal')).show();
    });
});
</script>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
