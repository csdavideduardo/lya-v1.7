<?php
require 'db_config.php';

if (!isset($_SESSION['company_id'])) { http_response_code(401); exit; }
$company_id = $_SESSION['company_id'];

$input = json_decode(file_get_contents('php://input'), true);
$order_id = $input['order_id'] ?? null;
$new_stage = $input['new_stage'] ?? null;

if (!$order_id || !$new_stage) { http_response_code(400); exit; }

// Verificamos que la orden pertenezca a la compañía del usuario antes de actualizar
$stmt = $conn->prepare("UPDATE orders SET order_stage = ? WHERE id = ? AND company_id = ?");
$stmt->bind_param("sii", $new_stage, $order_id, $company_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Etapa de la orden actualizada.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Error al actualizar.']);
}

$stmt->close();
$conn->close();
?>