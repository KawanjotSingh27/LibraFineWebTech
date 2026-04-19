<?php
// php/db.php — Database Connection
// Change these credentials to match your MySQL setup

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'library_db');

// Fine rates (₹ per day)
define('FINE_RATE_TIER1', 2);   // Days 1–7 overdue
define('FINE_RATE_TIER2', 5);   // Days 8–14 overdue
define('FINE_RATE_TIER3', 10);  // Days 15+ overdue
define('LOAN_DAYS', 14);        // Standard loan period in days

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
        exit;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Calculate fine based on overdue days
 * Tier 1: ₹2/day for days 1–7
 * Tier 2: ₹5/day for days 8–14
 * Tier 3: ₹10/day for days 15+
 */
function calculateFine(int $overdueDays): float {
    if ($overdueDays <= 0) return 0.0;

    $fine = 0.0;
    $tier1Days = min($overdueDays, 7);
    $tier2Days = max(0, min($overdueDays - 7, 7));
    $tier3Days = max(0, $overdueDays - 14);

    $fine += $tier1Days * FINE_RATE_TIER1;
    $fine += $tier2Days * FINE_RATE_TIER2;
    $fine += $tier3Days * FINE_RATE_TIER3;

    return $fine;
}

// CORS headers (for development)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
?>
