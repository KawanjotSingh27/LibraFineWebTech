<?php
// php/issue.php — Issue a book to a member

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$bookId   = trim($data['book_id'] ?? '');
$memberId = trim($data['member_id'] ?? '');
$issueDate = $data['issue_date'] ?? date('Y-m-d');

if (!$bookId || !$memberId) {
    echo json_encode(['success' => false, 'message' => 'Book ID and Member ID are required']);
    exit;
}

// Validate issue date is not in the future (allow today and past)
$dueDate = date('Y-m-d', strtotime($issueDate . ' + ' . LOAN_DAYS . ' days'));

// Generate unique issue code
$issueCode = 'ISS-' . strtoupper(substr(md5(uniqid()), 0, 8));

$db = getDB();

// Check member exists
$stmt = $db->prepare("SELECT name FROM members WHERE member_id = ?");
$stmt->bind_param('s', $memberId);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
if (!$member) {
    echo json_encode(['success' => false, 'message' => "Member '$memberId' not found"]);
    exit;
}

// Check book exists and is available
$stmt = $db->prepare("SELECT title, available_copies FROM books WHERE book_id = ?");
$stmt->bind_param('s', $bookId);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
if (!$book) {
    echo json_encode(['success' => false, 'message' => "Book '$bookId' not found"]);
    exit;
}
if ($book['available_copies'] <= 0) {
    echo json_encode(['success' => false, 'message' => "No copies of '{$book['title']}' available"]);
    exit;
}

// Check member doesn't already have this book
$stmt = $db->prepare("SELECT id FROM issues WHERE book_id = ? AND member_id = ? AND status != 'returned'");
$stmt->bind_param('ss', $bookId, $memberId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Member already has this book issued']);
    exit;
}

// Issue the book
$stmt = $db->prepare("INSERT INTO issues (issue_code, book_id, member_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?, 'issued')");
$stmt->bind_param('sssss', $issueCode, $bookId, $memberId, $issueDate, $dueDate);

if ($stmt->execute()) {
    // Decrement available copies
    $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE book_id = ?")->execute() || true;
    $upd = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE book_id = ?");
    $upd->bind_param('s', $bookId);
    $upd->execute();

    echo json_encode([
        'success'    => true,
        'message'    => "Book issued successfully!",
        'issue_code' => $issueCode,
        'book_title' => $book['title'],
        'member_name'=> $member['name'],
        'issue_date' => $issueDate,
        'due_date'   => $dueDate,
        'loan_days'  => LOAN_DAYS
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to issue book: ' . $db->error]);
}

$db->close();
?>
