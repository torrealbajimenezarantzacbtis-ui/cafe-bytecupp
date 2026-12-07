<?php
require_once __DIR__ . '/includes/layout.php';

$usuario = usuario_actual();

/* ---------- Acciones POST ---------- */
if (es_post()) {
    csrf_verificar();
    $accion = post('accion');

    if (isset($_POST['eliminar'])) {                      // quitar un producto
        unset($_SESSION['carrito'][(int) $_POST['eliminar']]);
        redirigir('carrito.php');
    }

    if ($accion === 'actualizar') {                      // cambiar cantidades
        foreach (($_POST['cantidad'] ?? []) as $id => $cant) {
            $id = (int) $id;
            $cant = (int) $cant;
            if (!isset($_SESSION['carrito'][$id])) { continue; }
            if ($cant <= 0) { unset($_SESSION['carrito'][$id]); }
            else { $_SESSION['carrito'][$id] = min($cant, MAX_POR_PRODUCTO); }
        }
        flash('ok', 'Carrito actualizado.');
        redirigir('carrito.php');
    }

    if ($accion === 'pedir') {                           // crear el pedido
        $nombre = $usuario ? $usuario['nombre'] : post('nombre');
        $nota = mb_substr(post('nota'), 0, 200);
        $error = validar_nombre($nombre);
        if (!carrito()) { $error = 'Tu carrito está vacío.'; }

        if ($error === null) {
            $db = db();
            $db->begin_transaction();
            try {
                $ids = array_keys(carrito());
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $prods = [];
                foreach (filas("SELECT id_producto, nombre, precio, stock, activo FROM productos
                                WHERE id_producto IN ($ph) FOR UPDATE", str_repeat('i', count($ids)), $ids) as $f) {
                    $prods[(int) $f['id_producto']] = $f;
                }

                $subtotal = 0.0;
                foreach (carrito() as $id => $cant) {
                    $p = $prods[$id] ?? null;
                    if (!$p || !$p['activo']) { throw new RuntimeException('Un producto de tu carrito ya no está disponible.'); }
                    if ($cant > (int) $p['stock']) { throw new RuntimeException('Solo quedan ' . (int) $p['stock'] . ' de ' . $p['nombre'] . '.'); }
                    $subtotal += $p['precio'] * $cant;
                }

                $desc = $usuario ? descuento_disponible((int) $usuario['id_usuario']) : ['pct' => 0, 'origen' => '', 'id_bono' => null];
                $total = round($subtotal * (100 - $desc['pct']) / 100, 2);
                $codigo = strtoupper(bin2hex(random_bytes(5)));
                $idUsuario = $usuario ? (int) $usuario['id_usuario'] : null;

                ejecutar('INSERT INTO pedidos (codigo, id_usuario, nombre_cliente, nota, total, descuento_aplicado)
                          VALUES (?, ?, ?, ?, ?, ?)', 'sissdi',
                    [$codigo, $idUsuario, $nombre, $nota, $total, $desc['pct']]);
                $idPedido = ultimo_id();

                foreach (carrito() as $id => $cant) {
                    ejecutar('INSERT INTO detalle_pedidos (id_pedido, id_producto, cantidad, precio_unitario)
                              VALUES (?, ?, ?, ?)', 'iiid', [$idPedido, $id, $cant, $prods[$id]['precio']]);
                    ejecutar('UPDATE productos SET stock = stock - ? WHERE id_producto = ?', 'ii', [$cant, $id]);
                }

                if ($usuario) {
                    ejecutar('UPDATE usuarios SET puntos = puntos + ? WHERE id_usuario = ?', 'ii',
                        [puntos_por_total($total), $idUsuario]);
                    if ($desc['id_bono']) {
                        ejecutar('UPDATE bonos_reclamados SET usado = 1 WHERE id_bono = ?', 'i', [$desc['id_bono']]);
                    }
                }

                $db->commit();
                unset($_SESSION['carrito']);
                redirigir('pedido.php?c=' . $codigo);
            } catch (RuntimeException $ex) {
                $db->rollback();
                $error = $ex->getMessage();
            } catch (mysqli_sql_exception $ex) {
                $db->rollback();
                $error = 'No pudimos registrar tu pedido. Inténtalo de nuevo.';
            }
        }
        flash('error', $error);
        redirigir('carrito.php');
    }
}

/* ---------- Datos para mostrar ---------- */
$lineas = [];
$subtotal = 0.0;
$quitados = false;
if (carrito()) {
    $ids = array_keys(carrito());
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $prods = [];
    foreach (filas("SELECT id_producto, nombre, precio, stock, imagen FROM productos
                    WHERE activo = 1 AND id_producto IN ($ph)", str_repeat('i', count($ids)), $ids) as $f) {
        $prods[(int) $f['id_producto']] = $f;
    }
    foreach (carrito() as $id => $cant) {
        if (!isset($prods[$id])) { unset($_SESSION['carrito'][$id]); $quitados = true; continue; }
        $p = $prods[$id];
        $lineas[] = ['p' => $p, 'cant' => $cant, 'sub' => $p['precio'] * $cant];
        $subtotal += $p['precio'] * $cant;
    }
}
if ($quitados) { flash('error', 'Quitamos del carrito productos que ya no están disponibles.'); }

$desc = $usuario ? descuento_disponible((int) $usuario['id_usuario']) : ['pct' => 0, 'origen' => ''];
$ahorro = round($subtotal * $desc['pct'] / 100, 2);
$total = $subtotal - $ahorro;

encabezado('Carrito', 'carrito');
?>
<section class="seccion">
    <h1>Tu carrito</h1>
    <?= flash_mostrar() ?>

<?php if (!$lineas) { ?>
    <div class="vacio">
        <p>Tu carrito está vacío. Elige algo rico del menú.</p>
        <a class="btn" href="menu.php">Ver el menú</a>
    </div>
<?php } else { ?>
    <?php if (!$usuario) { ?>
        <p class="aviso aviso-info">¿Tienes cuenta? <a href="login.php">Inicia sesión</a> para usar tu descuento y ganar puntos.</p>
    <?php } elseif ($desc['pct'] > 0) { ?>
        <p class="aviso aviso-ok">Descuento activo: <?= (int) $desc['pct'] ?>% (<?= $desc['origen'] === 'bono' ? 'bono reclamado' : 'bienvenida' ?>).</p>
    <?php } ?>

    <form method="post" action="carrito.php" id="form-actualizar">
        <?= csrf_campo() ?>
        <button type="submit" name="accion" value="actualizar" hidden>Actualizar</button>
        <div class="tabla-scroll">
        <table class="tabla">
            <caption class="solo-lector">Productos en tu carrito</caption>
            <thead>
                <tr><th scope="col">Producto</th><th scope="col">Precio</th><th scope="col">Cantidad</th><th scope="col">Subtotal</th><th scope="col"><span class="solo-lector">Quitar</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($lineas as $l) { $p = $l['p']; ?>
                <tr>
                    <td class="celda-producto">
                        <img src="<?= e($p['imagen']) ?>" alt="" width="56" height="42">
                        <?= e($p['nombre']) ?>
                    </td>
                    <td><?= moneda($p['precio']) ?></td>
                    <td>
                        <label class="solo-lector" for="c<?= (int) $p['id_producto'] ?>">Cantidad de <?= e($p['nombre']) ?></label>
                        <input class="cantidad" id="c<?= (int) $p['id_producto'] ?>" type="number" name="cantidad[<?= (int) $p['id_producto'] ?>]"
                               value="<?= (int) $l['cant'] ?>" min="0" max="<?= min((int) $p['stock'], MAX_POR_PRODUCTO) ?>">
                    </td>
                    <td><?= moneda($l['sub']) ?></td>
                    <td><button class="enlace-boton" type="submit" name="eliminar" value="<?= (int) $p['id_producto'] ?>">Quitar</button></td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr><th scope="row" colspan="3">Subtotal</th><td colspan="2"><?= moneda($subtotal) ?></td></tr>
                <?php if ($ahorro > 0) { ?>
                    <tr><th scope="row" colspan="3">Descuento (<?= (int) $desc['pct'] ?>%)</th><td colspan="2">− <?= moneda($ahorro) ?></td></tr>
                <?php } ?>
                <tr class="fila-total"><th scope="row" colspan="3">Total a pagar en mostrador</th><td colspan="2"><?= moneda($total) ?></td></tr>
            </tfoot>
        </table>
        </div>
        <button class="btn btn-claro" type="submit" name="accion" value="actualizar">Actualizar cantidades</button>
    </form>

    <form method="post" action="carrito.php" id="form-pedir" class="formulario formulario-pedido" data-pedir>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="pedir">
        <h2>¿A nombre de quién lo preparamos?</h2>
        <?php if ($usuario) { ?>
            <p>Pedido a nombre de <strong><?= e($usuario['nombre']) ?></strong>. Ganarás <strong><?= puntos_por_total($total) ?> puntos</strong>.</p>
        <?php } else { ?>
            <label for="nombre">Tu nombre</label>
            <input id="nombre" name="nombre" type="text" required minlength="2" maxlength="100" autocomplete="name">
        <?php } ?>
        <label for="nota">Indicaciones (opcional)</label>
        <input id="nota" name="nota" type="text" maxlength="200" placeholder="Ej.: sin azúcar, leche deslactosada">
        <button class="btn btn-grande" type="submit">Pedir mi café</button>
    </form>
<?php } ?>
</section>

<!-- Pantalla de carga que aparece al pedir (la controla assets/js/app.js) -->
<div class="carga" id="carga" role="status" aria-live="polite" hidden>
    <div class="carga-taza" aria-hidden="true"><span></span></div>
    <p class="carga-linea"><code id="carga-barra">Cargando café… ░░░░░░░░░░ 0%</code></p>
    <p class="carga-final" id="carga-final"></p>
</div>
<?php pie(); ?>
