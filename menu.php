<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/componentes.php';

$idCat = (int) ($_GET['categoria'] ?? 0);
$buscar = trim((string) ($_GET['q'] ?? ''));

/* Agregar al carrito (POST con token CSRF) */
if (es_post() && post('accion') === 'agregar') {
    csrf_verificar();
    $id = (int) post('id');
    $p = fila('SELECT id_producto, nombre, stock FROM productos WHERE id_producto = ? AND activo = 1', 'i', [$id]);
    $volver = [];
    if (post('volver') !== '') {
        parse_str(post('volver'), $v);
        if (!empty($v['categoria'])) { $volver['categoria'] = (int) $v['categoria']; }
        if (!empty($v['q'])) { $volver['q'] = mb_substr((string) $v['q'], 0, 60); }
    }
    if (!$p) {
        flash('error', 'Ese producto ya no está disponible.');
    } else {
        $actual = $_SESSION['carrito'][$id] ?? 0;
        if ($actual >= min((int) $p['stock'], MAX_POR_PRODUCTO)) {
            flash('error', 'Ya tienes el máximo disponible de ' . $p['nombre'] . '.');
        } else {
            $_SESSION['carrito'][$id] = $actual + 1;
            flash('ok', $p['nombre'] . ' se agregó a tu carrito.');
        }
    }
    redirigir('menu.php' . ($volver ? '?' . http_build_query($volver) : ''));
}

$categorias = filas('SELECT id_categoria, nombre FROM categorias ORDER BY nombre');

$sql = 'SELECT p.*, c.nombre AS categoria FROM productos p
        JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE p.activo = 1';
$tipos = '';
$params = [];
if ($idCat > 0) {
    $sql .= ' AND p.id_categoria = ?';
    $tipos .= 'i';
    $params[] = $idCat;
}
if ($buscar !== '') {
    $sql .= ' AND (p.nombre LIKE ? OR p.descripcion LIKE ?)';
    $tipos .= 'ss';
    $params[] = $params[] = '%' . $buscar . '%';
}
$sql .= ' ORDER BY c.nombre, p.nombre';
$productos = filas($sql, $tipos, $params);

$volver = http_build_query(array_filter(['categoria' => $idCat ?: null, 'q' => $buscar ?: null]));

encabezado('Menú', 'menu');
?>
<section class="seccion">
    <h1>Nuestro menú</h1>
    <?= flash_mostrar() ?>

    <form class="filtros" method="get" action="menu.php" role="search">
        <label for="q" class="solo-lector">Buscar en el menú</label>
        <input id="q" type="search" name="q" value="<?= e($buscar) ?>" placeholder="Buscar: latte, concha…" maxlength="60">
        <label for="categoria" class="solo-lector">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $c) { ?>
                <option value="<?= (int) $c['id_categoria'] ?>"<?= $idCat === (int) $c['id_categoria'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php } ?>
        </select>
        <button class="btn" type="submit">Filtrar</button>
    </form>

    <?php if (!$productos) { ?>
        <p class="vacio">No encontramos productos con ese filtro. <a href="menu.php">Ver todo el menú</a></p>
    <?php } else { ?>
        <div class="rejilla-productos">
            <?php foreach ($productos as $p) { tarjeta_producto($p, true, $volver); } ?>
        </div>
    <?php } ?>
</section>
<?php pie(); ?>
