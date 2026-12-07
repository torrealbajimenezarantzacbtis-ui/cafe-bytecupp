<?php
require_once __DIR__ . '/includes/layout.php';

$codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['c'] ?? '')));
$pedido = $codigo !== '' ? fila('SELECT * FROM pedidos WHERE codigo = ?', 's', [$codigo]) : null;
if (!$pedido) {
    http_response_code(404);
    encabezado('Pedido no encontrado');
    echo '<section class="seccion"><h1>No encontramos ese pedido</h1><p><a href="menu.php">Volver al menú</a></p></section>';
    pie();
    exit;
}

$detalles = filas('SELECT d.cantidad, d.precio_unitario, p.nombre
                   FROM detalle_pedidos d JOIN productos p ON p.id_producto = d.id_producto
                   WHERE d.id_pedido = ?', 'i', [(int) $pedido['id_pedido']]);
$subtotal = 0.0;
foreach ($detalles as $d) { $subtotal += $d['cantidad'] * $d['precio_unitario']; }
$puntos = $pedido['id_usuario'] ? puntos_por_total((float) $pedido['total']) : 0;

encabezado('Pedido #' . $pedido['id_pedido'], '');
?>
<section class="seccion ticket-pagina">
    <h1>¡Gracias, <?= e($pedido['nombre_cliente']) ?>!</h1>
    <p class="estado estado-<?= e($pedido['estado']) ?>">Estado: <?= e(ESTADOS_PEDIDO[$pedido['estado']] ?? $pedido['estado']) ?></p>

    <article class="ticket">
        <header>
            <img src="<?= e(logo_url()) ?>" alt="" width="56" height="56">
            <h2><?= e(SITIO_NOMBRE) ?></h2>
            <p><?= e(SITIO_CIUDAD) ?></p>
        </header>
        <p class="ticket-datos">
            Pedido #<?= (int) $pedido['id_pedido'] ?> · Código <?= e($pedido['codigo']) ?><br>
            <?= e($pedido['fecha_pedido']) ?>
        </p>
        <ul class="ticket-lineas">
            <?php foreach ($detalles as $d) { ?>
                <li><span><?= e($d['nombre']) ?> × <?= (int) $d['cantidad'] ?></span><span><?= moneda($d['cantidad'] * $d['precio_unitario']) ?></span></li>
            <?php } ?>
        </ul>
        <?php if ((int) $pedido['descuento_aplicado'] > 0) { ?>
            <p class="ticket-suma"><span>Subtotal</span><span><?= moneda($subtotal) ?></span></p>
            <p class="ticket-suma"><span>Descuento <?= (int) $pedido['descuento_aplicado'] ?>%</span><span>− <?= moneda($subtotal - $pedido['total']) ?></span></p>
        <?php } ?>
        <p class="ticket-suma ticket-total"><span>Total</span><span><?= moneda($pedido['total']) ?> MXN</span></p>
        <?php if ($pedido['nota']) { ?><p class="ticket-nota">Indicaciones: <?= e($pedido['nota']) ?></p><?php } ?>
        <p class="ticket-pie">
            Paga en el mostrador al recoger.<br>
            <?php if ($puntos > 0) { ?>Puntos ganados: <?= $puntos ?><br><?php } ?>
            Guarda este código para consultar tu pedido.
        </p>
    </article>

    <div class="acciones no-imprimir">
        <button class="btn" type="button" data-imprimir>Imprimir o guardar como PDF</button>
        <a class="btn btn-claro" href="menu.php">Seguir pidiendo</a>
    </div>
</section>
<?php pie(); ?>
