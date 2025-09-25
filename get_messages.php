<?php
require 'db_config.php';

if (!isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
    exit;
}
$company_id = $_SESSION['company_id'];
$sender_id = $_GET['sender_id'] ?? null;

if (!$sender_id) {
    http_response_code(400);
    exit;
}

$stmt_conv = $conn->prepare("SELECT id FROM conversations WHERE sender_id = ? AND company_id = ?");
$stmt_conv->bind_param("si", $sender_id, $company_id);
$stmt_conv->execute();
$conversation = $stmt_conv->get_result()->fetch_assoc();
$stmt_conv->close();

$response_data = ['messages' => [], 'order_stage' => 'En consulta']; // Valor por defecto

if ($conversation) {
    $conversation_id = $conversation['id'];

    // Buscar mensajes
    $stmt_msg = $conn->prepare("SELECT message_text, is_from_user, message_type, media_url FROM messages WHERE conversation_id = ? ORDER BY timestamp ASC");
    $stmt_msg->bind_param("i", $conversation_id);
    $stmt_msg->execute();
    $res = $stmt_msg->get_result();
    while ($row = $res->fetch_assoc()) {
        $response_data['messages'][] = $row;
    }
    $stmt_msg->close();

    // Buscar etapa de la última orden
    $stmt_order = $conn->prepare("SELECT order_stage FROM orders WHERE conversation_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt_order->bind_param("i", $conversation_id);
    $stmt_order->execute();
    $order_res = $stmt_order->get_result()->fetch_assoc();
    if ($order_res) {
        $response_data['order_stage'] = $order_res['order_stage'];
    }
    $stmt_order->close();
}

echo json_encode($response_data);
$conn->close();
?>