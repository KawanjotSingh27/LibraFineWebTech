<?php
// php/records.php — Fetch all issue records + dashboard stats

require_once 'db.php';

$db = getDB();
$filter = $_GET['filter'] ?? 'all';  // all | issued | overdue | returned

// Auto-update overdue statuses before fetching
$db->query("
    UPDATE issues
    SET status = 'overdue', days_overdue = DATEDIFF(CURDATE(), due_date)
    WHERE status = 'issued' AND due_date < CURDATE()
");

// Also update fine amounts for overdue records
$db->query("
    UPDATE issues SET fine_amount = (
        CASE
            WHEN days_overdue <= 7  THEN days_overdue * " . FINE_RATE_TIER1 . "
            WHEN days_overdue <= 14 THEN (7 * " . FINE_RATE_TIER1 . ") + ((days_overdue - 7) * " . FINE_RATE_TIER2 . ")
            ELSE (7 * " . FINE_RATE_TIER1 . ") + (7 * " . FINE_RATE_TIER2 . ") + ((days_overdue - 14) * " . FINE_RATE_TIER3 . ")
        END
    )
    WHERE status = 'overdue' AND fine_paid = 0
");

// Dashboard Stats
$stats = [];
$res = $db->query("SELECT COUNT(*) AS total FROM issues");
$stats['total_issues'] = $res->fetch_assoc()['total'];

$res = $db->query("SELECT COUNT(*) AS cnt FROM issues WHERE status = 'issued'");
$stats['currently_issued'] = $res->fetch_assoc()['cnt'];

$res = $db->query("SELECT COUNT(*) AS cnt FROM issues WHERE status = 'overdue'");
$stats['overdue'] = $res->fetch_assoc()['cnt'];

$res = $db->query("SELECT COUNT(*) AS cnt FROM issues WHERE status = 'returned'");
$stats['returned'] = $res->fetch_assoc()['cnt'];

$res = $db->query("SELECT COALESCE(SUM(fine_amount),0) AS total FROM issues WHERE status IN ('overdue','returned') AND fine_paid = 0");
$stats['pending_fines'] = (float)$res->fetch_assoc()['total'];

$res = $db->query("SELECT COALESCE(SUM(fine_amount),0) AS total FROM issues WHERE fine_paid = 1");
$stats['collected_fines'] = (float)$res->fetch_assoc()['total'];

// Records query
$where = match($filter) {
    'issued'   => "WHERE i.status = 'issued'",
    'overdue'  => "WHERE i.status = 'overdue'",
    'returned' => "WHERE i.status = 'returned'",
    default    => ''
};

$result = $db->query("
    SELECT
        i.issue_code, i.book_id, i.member_id,
        b.title AS book_title, b.author,
        m.name AS member_name,
        i.issue_date, i.due_date, i.return_date,
        i.days_overdue, i.fine_amount, i.fine_paid, i.status,
        DATEDIFF(CURDATE(), i.due_date) AS current_overdue_days
    FROM issues i
    JOIN books b ON b.book_id = i.book_id
    JOIN members m ON m.member_id = i.member_id
    $where
    ORDER BY i.created_at DESC
");

$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

echo json_encode([
    'success' => true,
    'stats'   => $stats,
    'records' => $records,
    'fine_rates' => [
        'tier1' => FINE_RATE_TIER1,
        'tier2' => FINE_RATE_TIER2,
        'tier3' => FINE_RATE_TIER3,
        'loan_days' => LOAN_DAYS
    ]
]);

$db->close();
?>
