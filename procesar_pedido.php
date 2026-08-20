<?php
// C:\xampp\htdocs\DecorCorner\procesar_pedido.php

header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

// Respuesta predeterminada
$respuesta = [
    'exito' => false,
    'mensaje' => ''
];

// Recibir la entrada de datos JSON enviada por script.js
$jsonEntrada = file_get_contents('php://input');
$datos = json_decode($jsonEntrada, true);

if (!$datos) {
    $respuesta['mensaje'] = 'No se recibieron datos válidos en la petición.';
    echo json_encode($respuesta);
    exit;
}

$clienteData = $datos['cliente'] ?? null;
$productosCarrito = $datos['productos'] ?? [];

// 1. Validaciones básicas de presencia de datos
if (!$clienteData || empty($productosCarrito)) {
    $respuesta['mensaje'] = 'El formulario o el carrito están vacíos.';
    echo json_encode($respuesta);
    exit;
}

// 2. Sanitización y limpieza de campos del cliente
$nombre    = trim(filter_var($clienteData['nombre'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
$apellido  = trim(filter_var($clienteData['apellido'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
$correo    = trim(filter_var($clienteData['correo'] ?? '', FILTER_VALIDATE_EMAIL));
$telefono  = trim(filter_var($clienteData['telefono'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
$provincia = trim(filter_var($clienteData['provincia'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));
$direccion = trim(filter_var($clienteData['direccion'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS));

if (!$nombre || !$apellido || !$correo || !$telefono || !$provincia || !$direccion) {
    $respuesta['mensaje'] = 'Por favor completa todos los campos del formulario con información válida.';
    echo json_encode($respuesta);
    exit;
}

try {
    // Iniciar transacción MySQL para garantizar que todo se guarde junto o nada
    $pdo->beginTransaction();

    // 3. Insertar información del cliente
    $sqlCliente = "INSERT INTO clientes (nombre, apellido, correo, telefono, provincia, direccion) 
                   VALUES (:nombre, :apellido, :correo, :telefono, :provincia, :direccion)";
    $stmtCliente = $pdo->prepare($sqlCliente);
    $stmtCliente->execute([
        ':nombre'    => $nombre,
        ':apellido'  => $apellido,
        ':correo'    => $correo,
        ':telefono'  => $telefono,
        ':provincia' => $provincia,
        ':direccion' => $direccion
    ]);
    $cliente_id = $pdo->lastInsertId();

    // 4. Calcular total real en el servidor consultando los precios oficiales en la base de datos
    $totalCalculadoServer = 0.00;
    $itemsAInsertar = [];

    // Preparar consulta para verificar precio e id real del producto
    $stmtProd = $pdo->prepare("SELECT id, precio FROM productos WHERE id = :id LIMIT 1");

    foreach ($productosCarrito as $item) {
        $producto_id = intval($item['id']);
        $cantidad    = intval($item['cantidad']);

        if ($producto_id <= 0 || $cantidad <= 0) {
            throw new Exception("Cantidad o producto no válido en el carrito.");
        }

        $stmtProd->execute([':id' => $producto_id]);
        $prodBD = $stmtProd->fetch();

        if (!$prodBD) {
            throw new Exception("El producto con ID {$producto_id} no existe en la tienda.");
        }

        $precioUnitarioBD = floatval($prodBD['precio']);
        $subtotalBD       = $precioUnitarioBD * $cantidad;
        $totalCalculadoServer += $subtotalBD;

        $itemsAInsertar[] = [
            'producto_id'     => $producto_id,
            'cantidad'        => $cantidad,
            'precio_unitario' => $precioUnitarioBD,
            'subtotal'        => $subtotalBD
        ];
    }

    // 5. Insertar encabezado del pedido
    $sqlPedido = "INSERT INTO pedidos (cliente_id, total, metodo_pago, estado) 
                  VALUES (:cliente_id, :total, 'SINPE Móvil', 'pendiente')";
    $stmtPedido = $pdo->prepare($sqlPedido);
    $stmtPedido->execute([
        ':cliente_id' => $cliente_id,
        ':total'      => $totalCalculadoServer
    ]);
    $pedido_id = $pdo->lastInsertId();

    // 6. Insertar detalle del pedido
    $sqlDetalle = "INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, precio_unitario, subtotal) 
                   VALUES (:pedido_id, :producto_id, :cantidad, :precio_unitario, :subtotal)";
    $stmtDetalle = $pdo->prepare($sqlDetalle);

    foreach ($itemsAInsertar as $itemDetalle) {
        $stmtDetalle->execute([
            ':pedido_id'       => $pedido_id,
            ':producto_id'     => $itemDetalle['producto_id'],
            ':cantidad'        => $itemDetalle['cantidad'],
            ':precio_unitario' => $itemDetalle['precio_unitario'],
            ':subtotal'        => $itemDetalle['subtotal']
        ]);
    }

    // Confirmar la transacción
    $pdo->commit();

    // Responder con éxito
    $respuesta['exito'] = true;
    $respuesta['pedido_id'] = $pedido_id;
    $respuesta['total'] = $totalCalculadoServer;
    $respuesta['mensaje'] = 'Pedido registrado correctamente.';

} catch (Exception $e) {
    // Si algo falla, revertir todos los cambios en la base de datos
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $respuesta['mensaje'] = 'Error en el servidor: ' . $e->getMessage();
}

echo json_encode($respuesta);
?>