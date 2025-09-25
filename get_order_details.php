<?php
require 'db_config.php';

try {
    if (!isset($_SESSION['company_id'])) {
        http_response_code(401);
        throw new Exception('No autorizado. Sesión no encontrada.');
    }
    $company_id = $_SESSION['company_id'];
    $order_id = $_GET['order_id'] ?? null;

    if (!$order_id) {
        http_response_code(400);
        throw new Exception('Falta el ID de la orden.');
    }

    // --- INICIO DE LA CORRECCIÓN ---
    // Se ha eliminado "c.sales_stage" de la lista de campos a seleccionar.
    $sql_details = "SELECT
                        o.order_number, o.customer_name, o.customer_phone,
                        o.customer_email, o.customer_address, o.payment_status,
                        c.sender_id, c.sender_name
                    FROM
                        orders o
                    JOIN
                        conversations c ON o.conversation_id = c.id
                    WHERE
                        o.id = ? AND o.company_id = ?
                    LIMIT 1";
    // --- FIN DE LA CORRECCIÓN ---

    $stmt_details = $conn->prepare($sql_details);
    if ($stmt_details === false) {
        throw new Exception('Error al preparar la consulta de detalles: ' . $conn->error);
    }
    
    $stmt_details->bind_param("ii", $order_id, $company_id);
    
    if (!$stmt_details->execute()) {
        throw new Exception('Error al ejecutar la consulta de detalles: ' . $stmt_details->error);
    }
    
    $result_details = $stmt_details->get_result();
    $order_details = $result_details->fetch_assoc();
    $stmt_details->close();

    $sql_items = "SELECT product_name, quantity, price_at_sale FROM order_items WHERE order_id = ?";
    $stmt_items = $conn->prepare($sql_items);
    if ($stmt_items === false) {
        throw new Exception('Error al preparar la consulta de items: ' . $conn->error);
    }

    $stmt_items->bind_param("i", $order_id);

    if (!$stmt_items->execute()) {
        throw new Exception('Error al ejecutar la consulta de items: ' . $stmt_items->error);
    }
    
    $result_items = $stmt_items->get_result();
    $order_items = [];
    while($row = $result_items->fetch_assoc()) {
        $order_items[] = $row;
    }
    $stmt_items->close();

    echo json_encode([
        'details' => $order_details,
        'items' => $order_items
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>