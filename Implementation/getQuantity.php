<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/db_connection.php';

if (isset($_GET['outletId']) && isset($_GET['gasType'])) {
    $outletId = is_string($_GET['outletId'])
        ? filter_var($_GET['outletId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $gasType = is_string($_GET['gasType']) ? $_GET['gasType'] : '';
    $stockColumns = [
        '2.3kg' => 'gas_stock_2_3kg',
        '5kg' => 'gas_stock_5_0kg',
        '12.5kg' => 'gas_stock_12_5kg',
        '37.5kg' => 'gas_stock_37_5kg',
    ];

    if ($outletId === false || !isset($stockColumns[$gasType])) {
        echo json_encode(['success' => false, 'message' => 'Invalid gas type']);
    } else {
        $column = $stockColumns[$gasType];
        $stmt = $conn->prepare("SELECT `$column` FROM outlet_details WHERE outlet_id = ?");
        $stmt->bind_param("i", $outletId);

        if ($stmt->execute()) {
            $stmt->store_result();
            $stmt->bind_result($quantity);

            if ($stmt->num_rows > 0) {
                $stmt->fetch();
                echo json_encode(['success' => true, 'quantity' => $quantity]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No outlet found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Query failed']);
        }

        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
}

$conn->close();
?>
