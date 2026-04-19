<?php
// php/lookup.php — Fetch books & members for dropdowns

require_once 'db.php';

$db = getDB();
$type = $_GET['type'] ?? 'all';

$response = ['success' => true];

if ($type === 'all' || $type === 'books') {
    $res = $db->query("SELECT book_id, title, author, available_copies FROM books ORDER BY title");
    $books = [];
    while ($row = $res->fetch_assoc()) $books[] = $row;
    $response['books'] = $books;
}

if ($type === 'all' || $type === 'members') {
    $res = $db->query("SELECT member_id, name, email FROM members ORDER BY name");
    $members = [];
    while ($row = $res->fetch_assoc()) $members[] = $row;
    $response['members'] = $members;
}

if ($type === 'issues') {
    // Active issues (for return lookup)
    $res = $db->query("
        SELECT i.issue_code, i.book_id, b.title, i.member_id, m.name, i.due_date, i.status
        FROM issues i
        JOIN books b ON b.book_id = i.book_id
        JOIN members m ON m.member_id = i.member_id
        WHERE i.status != 'returned'
        ORDER BY i.due_date
    ");
    $issues = [];
    while ($row = $res->fetch_assoc()) $issues[] = $row;
    $response['issues'] = $issues;
}

echo json_encode($response);
$db->close();
?>
