<?php
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_movimiento = $_POST['tipo_movimiento'];
    $nombre          = trim($_POST['nombre']);
    $descripcion     = trim($_POST['descripcion']);
    $cantidad        = intval($_POST['cantidad']);
    $precio          = floatval($_POST['precio']);
    $categoria_id    = intval($_POST['categoria_id']);

    try {
        // 1. Iniciar Transacción Explícita
        $pdo->beginTransaction();

        // Crear el registro maestro de la Transacción (Estado Inicial)
        $stmtTx = $pdo->prepare("INSERT INTO transacciones (estado) VALUES ('Exitosa')");
        $stmtTx->execute();
        $transaccion_id = $pdo->lastInsertId();

        if ($tipo_movimiento === 'Ingreso') {
            // Verificar si el producto ya existe para actualizar stock o crearlo
            $stmtCheck = $pdo->prepare("SELECT id FROM productos WHERE nombre = ?");
            $stmtCheck->execute([$nombre]);
            $producto = $stmtCheck->fetch();

            if ($producto) {
                $producto_id = $producto['id'];
                $stmtUpdate = $pdo->prepare("UPDATE productos SET cantidad = cantidad + ? WHERE id = ?");
                $stmtUpdate->execute([$cantidad, $producto_id]);
            } else {
                $stmtInsert = $pdo->prepare("INSERT INTO productos (nombre, descripcion, cantidad, precio, categoria_id) VALUES (?, ?, ?, ?, ?)");
                $stmtInsert->execute([$nombre, $descripcion, $cantidad, $precio, $categoria_id]);
                $producto_id = $pdo->lastInsertId();
            }

            // Registrar Movimiento
            $stmtMov = $pdo->prepare("INSERT INTO movimientos (transaccion_id, producto_id, tipo, cantidad) VALUES (?, ?, 'Entrada', ?)");
            $stmtMov->execute([$transaccion_id, $producto_id, $cantidad]);

        } else if ($tipo_movimiento === 'Salida') {
            // Buscar el producto para validar existencias actuales
            $stmtCheck = $pdo->prepare("SELECT id, cantidad FROM productos WHERE nombre = ?");
            $stmtCheck->execute([$nombre]);
            $producto = $stmtCheck->fetch();

            if (!$producto || $producto['cantidad'] < $cantidad) {
                // Forzamos la falla para lanzar el catch si no cumple los requisitos de negocio
                throw new Exception("Stock insuficiente o producto inexistente para realizar el despacho.");
            }

            $producto_id = $producto['id'];

            // Restar inventario
            $stmtUpdate = $pdo->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id = ?");
            $stmtUpdate->execute([$cantidad, $producto_id]);

            // Registrar Movimiento
            $stmtMov = $pdo->prepare("INSERT INTO movimientos (transaccion_id, producto_id, tipo, cantidad) VALUES (?, ?, 'Salida', ?)");
            $stmtMov->execute([$transaccion_id, $producto_id, $cantidad]);
        }

        // Si todos los querys funcionaron correctamente, consolidamos la Base de Datos
        $pdo->commit();
        header("Location: ../index.php?status=success");
        exit;

    } catch (Exception $e) {
        // Si algo falló, revertimos todo lo hecho dentro de la transacción activa
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Registrar de forma aislada la transacción fallida con fines de auditoría
        try {
            $stmtTxFallida = $pdo->prepare("INSERT INTO transacciones (estado) VALUES ('Fallida')");
            $stmtTxFallida->execute();
        } catch (Exception $err_db) {
            // Silenciar errores secundarios de red
        }

        // Redireccionar enviando el error de vuelta a la UI
        header("Location: ../index.php?status=error&msg=" . urlencode($e->getMessage()));
        exit;
    }
}
?>
