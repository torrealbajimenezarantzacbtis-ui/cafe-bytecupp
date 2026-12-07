<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/componentes.php';

$destacados = filas(
    'SELECT p.*, c.nombre AS categoria, COALESCE(SUM(d.cantidad), 0) AS vendidos
     FROM productos p
     JOIN categorias c ON c.id_categoria = p.id_categoria
     LEFT JOIN detalle_pedidos d ON d.id_producto = p.id_producto
     WHERE p.activo = 1
     GROUP BY p.id_producto, c.nombre
     ORDER BY vendidos DESC, p.id_producto ASC
     LIMIT 3'
);

encabezado('Inicio', 'inicio');
?>
<section class="hero">
    <div class="hero-texto">
        <h1>Tu café te espera, sin filas.</h1>
        <p class="eslogan">“<?= e(SITIO_ESLOGAN) ?>”</p>
        <p>Pide desde tu salón o desde casa y recoge tu bebida en el mostrador cuando esté lista. Café de grano, pan del día y puntos en cada pedido.</p>
        <div class="acciones">
            <a class="btn btn-grande" href="menu.php">Pedir mi café</a>
            <a class="btn btn-claro btn-grande" href="#como-funciona">Cómo funciona</a>
        </div>
    </div>
    <figure class="hero-marca">
        <img src="<?= e(logo_url()) ?>" alt="Logotipo de <?= e(SITIO_NOMBRE) ?>" width="260" height="260">
        <figcaption>
            <code class="barra-carga" data-barra aria-label="Cargando café al 100 por ciento">Cargando café… ██████████ 100%</code>
        </figcaption>
    </figure>
</section>

<section class="seccion">
    <div class="seccion-titulo">
        <h2>Lo más pedido</h2>
        <a href="menu.php">Ver todo el menú</a>
    </div>
    <div class="rejilla-productos">
        <?php foreach ($destacados as $p) { tarjeta_producto($p, false); } ?>
        <?php if (!$destacados) { ?><p>Pronto tendremos productos disponibles.</p><?php } ?>
    </div>
</section>

<section class="seccion seccion-oscura" id="como-funciona">
    <h2>Cómo funciona</h2>
    <ol class="pasos">
        <li><strong>Elige</strong> tu bebida y tu pan en el menú y agrégalos al carrito.</li>
        <li><strong>Pide</strong> con tu nombre. Si tienes cuenta, el pedido te suma puntos.</li>
        <li><strong>Recoge</strong> en el mostrador cuando tu pedido aparezca como listo.</li>
    </ol>
</section>

<section class="seccion dos-columnas">
    <div>
        <h2>Gana puntos con cada pedido</h2>
        <p>Crea tu cuenta gratis y empieza con <?= PUNTOS_BIENVENIDA ?> puntos y un <?= DESC_BIENVENIDA ?>% de descuento en tu primer pedido.</p>
        <a class="btn" href="registro.php">Crear mi cuenta</a>
    </div>
    <ul class="lista-bonos">
        <?php foreach (BONOS as $b) { ?>
            <li><strong><?= $b['pct'] ?>% de descuento</strong> por <?= $b['pts'] ?> puntos</li>
        <?php } ?>
        <li>Ganas 1 punto por cada $<?= PESOS_POR_PUNTO ?> de compra</li>
    </ul>
</section>
<?php pie(); ?>
