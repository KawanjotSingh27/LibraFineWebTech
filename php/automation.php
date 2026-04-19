<?php
// php/automation.php
// Automation Script — Auto-updates overdue status and recalculates fines
// Schedule this as a CRON JOB to run daily:
//   0 0 * * * php /var/www/html/library-fine-calculator/php/automation.php >> /var/log/library_cron.log 2>&1

require_once 'db.php';

$db = getDB();
$today = date('Y-m-d');
$log = [];

// Step 1: Mark issued books as overdue if due_date has passed
$stmt = $db->query("
    UPDATE issues
    SET status = 'overdue',
        days_overdue = DATEDIFF(CURDATE(), due_date)
    WHERE status = 'issued' AND due_date < CURDATE()
");
$overdueMarked = $db->affected_rows;
$log[] = "[$today] Marked $overdueMarked book(s) as overdue";

// Step 2: Update days_overdue for existing overdue records
$db->query("
    UPDATE issues
    SET days_overdue = DATEDIFF(CURDATE(), due_date)
    WHERE status = 'overdue'
");
$log[] = "[$today] Updated overdue day counts";

// Step 3: Recalculate fines using tier-based logic
$db->query("
    UPDATE issues
    SET fine_amount = (
        CASE
            WHEN days_overdue <= 0  THEN 0
            WHEN days_overdue <= 7  THEN days_overdue * " . FINE_RATE_TIER1 . "
            WHEN days_overdue <= 14 THEN (7 * " . FINE_RATE_TIER1 . ") + ((days_overdue - 7) * " . FINE_RATE_TIER2 . ")
            ELSE (7 * " . FINE_RATE_TIER1 . ") + (7 * " . FINE_RATE_TIER2 . ") + ((days_overdue - 14) * " . FINE_RATE_TIER3 . ")
        END
    )
    WHERE status = 'overdue' AND fine_paid = 0
");
$log[] = "[$today] Recalculated fine amounts for all overdue books";

// Step 4: Get summary
$res = $db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(fine_amount),0) AS total FROM issues WHERE status = 'overdue'");
$summary = $res->fetch_assoc();
$log[] = "[$today] Summary — Overdue: {$summary['cnt']} books | Pending Fines: ₹{$summary['total']}";

// Output (useful when called via HTTP or CRON)
$response = [
    'success'       => true,
    'run_at'        => $today,
    'overdue_marked'=> $overdueMarked,
    'total_overdue' => (int)$summary['cnt'],
    'total_pending' => (float)$summary['total'],
    'log'           => $log
];

// Write to log file if running as CLI
if (php_sapi_name() === 'cli') {
    file_put_contents(__DIR__ . '/../automation_log.txt', implode("\n", $log) . "\n", FILE_APPEND);
    echo implode("\n", $log) . "\n";
} else {
    echo json_encode($response, JSON_PRETTY_PRINT);
}

$db->close();
?>
