<?php
require_once __DIR__ . '/db_connection.php';
header('Content-Type: application/json; charset=utf-8');

$outletId = isset($_GET['outletId']) && is_string($_GET['outletId'])
    ? trim($_GET['outletId'])
    : '';

if (!ctype_digit($outletId) || (int)$outletId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid outlet ID.']);
    $conn->close();
    exit;
}

$stmt = $conn->prepare("SELECT outlet_name FROM outlet_details WHERE outlet_id = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load outlet name.']);
    $conn->close();
    exit;
}

$stmt->bind_param("i", $outletId);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load outlet name.']);
    $stmt->close();
    $conn->close();
    exit;
}

$result = $stmt->get_result();
echo json_encode($result->fetch_assoc());
$stmt->close();
$conn->close();
?>
