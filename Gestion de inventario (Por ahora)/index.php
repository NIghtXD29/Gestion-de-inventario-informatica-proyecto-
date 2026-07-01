<?php 
require_once 'config/conexion.php'; 

// Obtener todas las categorías para el select
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();

// Obtener todos los productos con su categoría para la tabla
$query = "SELECT p.*, c.nombre as categoria 
          FROM productos p 
          LEFT JOIN categorias c ON p.categoria_id = c.id 
          ORDER BY p.id DESC";
$productos = $pdo->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">📦 Tecno-Innova | Sistema de Control de Inventario</span>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <?php if (isset($_GET['status'])): ?>
            <?php if ($_GET['status'] == 'success'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    ¡Operación realizada con éxito y stock actualizado!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['status'] == 'error'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error:</strong> <?php echo htmlspecialchars($_GET['msg'] ?? 'Ocurrió un problema inesperado.'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-secondary text-white fw-bold">
                        Registrar Movimiento / Producto
                    </div>
                    <div class="card-body">
                        <form action="actions/guardar_producto.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Acción Comercial</label>
                                <select name="tipo_movimiento" class="form-select" required>
                                    <option value="Ingreso">Nuevo Producto / Ingreso de Stock</option>
                                    <option value="Salida">Despacho / Salida de Inventario</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nombre del Producto</label>
                                <input type="text" name="nombre" class="form-control" placeholder="Ej. Monitor Exo Aio" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Descripción</label>
                                <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalles técnicos..."></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Cantidad</label>
                                    <input type="number" name="cantidad" class="form-control" min="1" value="1" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Precio Unitario</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" name="precio" class="form-control" placeholder="0.00" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Categoría</label>
                                <select name="categoria_id" class="form-select" required>
                                    <option value="">Seleccione una categoría</option>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-bold">Procesar Operación</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Existencias en Almacén</span>
                        <a href="actions/exportar_excel.php" class="btn btn-success btn-sm fw-bold">
                            📊 Exportar Reporte Financiero (Excel)
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="ps-3">ID</th>
                                        <th>Producto</th>
                                        <th>Categoría</th>
                                        <th class="text-center">Stock</th>
                                        <th class="text-end">Precio</th>
                                        <th class="text-end pe-3">Valor Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($productos)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No hay productos en inventario actualmente.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($productos as $p): 
                                            $valor_total = $p['cantidad'] * $p['precio'];
                                            $clase_stock = ($p['cantidad'] <= 5) ? 'table-danger text-danger fw-bold' : '';
                                        ?>
                                            <tr class="<?php echo $clase_stock; ?>">
                                                <td class="ps-3"><?php echo $p['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($p['nombre']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($p['descripcion']); ?></small>
                                                </td>
                                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($p['categoria']); ?></span></td>
                                                <td class="text-center"><?php echo $p['cantidad']; ?></td>
                                                <td class="text-end">$<?php echo number_format($p['precio'], 2); ?></td>
                                                <td class="text-end pe-3 fw-bold">$<?php echo number_format($valor_total, 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
