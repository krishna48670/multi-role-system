<?php
// dashboard/update_payment.php
session_start();
require_once '../db_connect.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

// Check session
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Please login first']);
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Only POST method allowed']);
    exit();
}

// Check required parameters
if (!isset($_POST['project_id']) || !isset($_POST['payment'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing project_id or payment']);
    exit();
}

// Get and validate inputs
$project_id = intval($_POST['project_id']);
$payment = trim($_POST['payment']);

if ($project_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid project ID']);
    exit();
}

// Allowed payment values
$allowed_payments = ['Paid', 'Overdue', 'Pending'];
if (!in_array($payment, $allowed_payments)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payment value. Allowed: Paid, Overdue, Pending']);
    exit();
}

// Check database connection
if (!$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit();
}

// Update query using prepared statement
$stmt = mysqli_prepare($conn, "UPDATE lead_projects SET payment = ? WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare query: ' . mysqli_error($conn)]);
    exit();
}

mysqli_stmt_bind_param($stmt, "si", $payment, $project_id);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Payment updated successfully',
            'payment' => $payment
        ]);
    } else {
        echo json_encode([
            'status' => 'warning', 
            'message' => 'No changes made. Project might not exist or already has this payment status.',
            'payment' => $payment
        ]);
    }
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_stmt_error($stmt)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>