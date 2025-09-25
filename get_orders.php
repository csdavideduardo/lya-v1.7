<?php
require 'db_config.php';

if (!isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
    exit;
}
$company_id = $_SESSION['company_id'];

$sql = "SELECT id, order_number, total_amount, customer_name, created_at, order_stage
        FROM orders
        WHERE company_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['created_at_formatted'] = date('d/m/Y h:i A', strtotime($row['created_at']));
        $orders[] = $row;
    }
}

echo json_encode($orders);
$conn->close();
?>