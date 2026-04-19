<?php
// php/return.php — Return a book and calculate fine

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$issueCode  = trim($data['issue_code'] ?? '');
$returnDate = $data['return_date'] ?? date('Y-m-d');
$finePaid   = isset($data['fine_paid']) ? (int)$data['fine_paid'] : 0;

if (!$issueCode) {
    echo json_encode(['success' => false, 'message' => 'Issue code is required']);
    exit;
}

$db = getDB();

// Fetch the issue record
$stmt = $db->prepare("
    SELECT i.*, b.title AS book_title, m.name AS member_name
    FROM issues i
    JOIN books b ON b.book_id = i.book_id
    JOIN members m ON m.member_id = i.member_id
    WHERE i.issue_code = ? AND i.status != 'returned'
");
$stmt->bind_param('s', $issueCode);
$stmt->execute();
$issue = $stmt->get_result()->fetch_assoc();

if (!$issue) {
    echo json_encode(['success' => false, 'message' => "Issue record '$issueCode' not found or already returned"]);
    exit;
}

// Calculate overdue days
$dueDate    = new DateTime($issue['due_date']);
$retDate    = new DateTime($returnDate);
$diff       = $dueDate->diff($retDate);
$overdueDays = ($retDate > $dueDate) ? (int)$diff->days : 0;
$fineAmount  = calculateFine($overdueDays);

// Build fine breakdown
$breakdown = [];
if ($overdueDays > 0) {
    $t1 = min($overdueDays, 7);
    $t2 = max(0, min($overdueDays - 7, 7));
    $t3 = max(0, $overdueDays - 14);
    if ($t1) $breakdown[] = "$t1 day(s) × ₹" . FINE_RATE_TIER1 . " = ₹" . ($t1 * FINE_RATE_TIER1);
    if ($t2) $breakdown[] = "$t2 day(s) × ₹" . FINE_RATE_TIER2 . " = ₹" . ($t2 * FINE_RATE_TIER2);
    if ($t3) $breakdown[] = "$t3 day(s) × ₹" . FINE_RATE_TIER3 . " = ₹" . ($t3 * FINE_RATE_TIER3);
}

// Update the issue record
$stmt = $db->prepare("
    UPDATE issues
    SET return_date = ?, days_overdue = ?, fine_amount = ?, fine_paid = ?, status = 'returned'
    WHERE issue_code = ?
");
$stmt->bind_param('sidis', $returnDate, $overdueDays, $fineAmount, $finePaid, $issueCode);

if ($stmt->execute()) {
    // Increment available copies
    $upd = $db->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE book_id = ?");
    $upd->bind_param('s', $issue['book_id']);
    $upd->execute();

    echo json_encode([
        'success'      => true,
        'message'      => $fineAmount > 0 ? "Book returned with fine of ₹$fineAmount" : "Book returned on time. No fine!",
        'issue_code'   => $issueCode,
        'book_title'   => $issue['book_title'],
        'member_name'  => $issue['member_name'],
        'issue_date'   => $issue['issue_date'],
        'due_date'     => $issue['due_date'],
        'return_date'  => $returnDate,
        'days_overdue' => $overdueDays,
        'fine_amount'  => $fineAmount,
        'fine_paid'    => $finePaid,
        'breakdown'    => $breakdown
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to process return: ' . $db->error]);
}

$db->close();
?>
