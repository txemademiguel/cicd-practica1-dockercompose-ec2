<?php
// Archivo: php/src/index.php
// 1. Forzar la cabecera HTTP con codificación UTF-8
header('Content-Type: text/html; charset=utf-8');

$host = getenv('DB_HOST') ?: 'db_mysql';
$dbname = getenv('DB_NAME') ?: 'tienda_db';
$user = getenv('DB_USER') ?: 'usuario_daw';

// Lectura del secreto desde el sistema de archivos montado por Docker
$passFile = '/run/secrets/db_password';
$password = file_exists($passFile) ? trim(file_get_contents($passFile)) : '';

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

// Recoger parámetro GET para el filtro de búsqueda
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$precioMax = isset($_GET['precio_max']) && is_numeric($_GET['precio_max']) ? floatval($_GET['precio_max']) : null;

$productos = [];
$errorMsg = null;

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Construcción dinámica de la consulta SQL filtrada
    $sql = "SELECT id, nombre, precio, stock FROM productos WHERE 1=1";
    $params = [];

    if (!empty($busqueda)) {
        $sql .= " AND nombre LIKE :busqueda";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    if ($precioMax !== null && $precioMax > 0) {
        $sql .= " AND precio <= :precio_max";
        $params[':precio_max'] = $precioMax;
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $errorMsg = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos - Nginx + PHP + MySQL + phpMyAdmin</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 30px; color: #333; }
        h1 { color: #1b365d; margin-bottom: 5px; }
        .subtitle { color: #555; margin-bottom: 25px; font-size: 0.95em; }
        .filter-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); margin-bottom: 25px; max-width: 850px; }
        .filter-form { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group label { font-weight: bold; font-size: 0.85em; color: #444; }
        .form-group input { padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95em; }
        .btn { padding: 8px 18px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.9em; text-decoration: none; }
        .btn-primary { background: #007bff; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        table { border-collapse: collapse; width: 100%; max-width: 850px; background: white; box-shadow: 0 2px 6px rgba(0,0,0,0.08); border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #1b365d; color: white; font-weight: 600; }
        tr:hover { background-color: #f8f9fa; }
        .badge { background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: bold; }
        .error-box { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; border: 1px solid #f5c6cb; max-width: 850px; }
        .info-link { margin-top: 20px; display: inline-block; color: #007bff; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

    <h1>🛒 Catálogo de Productos (2º DAW)</h1>
    <p class="subtitle">Servidor Web: <strong>Nginx</strong> | Backend: <strong>PHP-FPM (PDO)</strong> | BD: <strong>MySQL 8.0</strong> | Gestión: <strong>phpMyAdmin (:8081)</strong></p>

    <!-- Formulario de Filtro Dinámico GET -->
    <div class="filter-card">
        <form method="GET" action="index.php" class="filter-form">
            <div class="form-group">
                <label for="buscar">Buscar por nombre:</label>
                <input type="text" id="buscar" name="buscar" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Portátil, Monitor...">
            </div>
            <div class="form-group">
                <label for="precio_max">Precio Máximo (€):</label>
                <input type="number" step="0.01" id="precio_max" name="precio_max" value="<?= $precioMax ? htmlspecialchars($precioMax, ENT_QUOTES, 'UTF-8') : '' ?>" placeholder="Ej. 200">
            </div>
            <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
            <a href="index.php" class="btn btn-secondary">❌ Limpiar</a>
        </form>
    </div>

    <?php if ($errorMsg): ?>
        <div class="error-box">
            <strong>❌ Error de conexión a MySQL:</strong> <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Producto</th>
                    <th>Precio (€)</th>
                    <th>Stock Disponible</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($productos) > 0): ?>
                    <?php foreach ($productos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><strong><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= number_format($p['precio'], 2, ',', '.') ?> €</td>
                            <td><span class="badge"><?= htmlspecialchars($p['stock'], ENT_QUOTES, 'UTF-8') ?> ud</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #777;">No se encontraron productos que coincidan con los criterios de búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="http://localhost:8081" target="_blank" class="info-link">🔗 Abrir phpMyAdmin (Puerto 8081) para administrar la base de datos</a></p>

</body>
</html>
