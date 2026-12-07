<?php
require_once __DIR__ . '/includes/layout.php';

const CAT_PROBLEMA = ['Pedido incorrecto', 'Retraso en mi pedido', 'Cobro o descuento', 'Producto en mal estado', 'Otro'];
const CAT_SUGERENCIA = ['Atención del personal', 'Menú y sabores', 'Limpieza e instalaciones', 'Sugerir un producto', 'Otro'];

$u = usuario_actual();
$errores = [];
$tipoError = '';
$v = ['nombre' => $u['nombre'] ?? '', 'correo' => $u['correo'] ?? '', 'ticket' => '', 'categoria' => '', 'mensaje' => '', 'calificacion' => ''];

if (es_post()) {
    csrf_verificar();
    $tipo = post('tipo');
    $v = [
        'nombre' => post('nombre'), 'correo' => strtolower(post('correo')), 'ticket' => post('ticket'),
        'categoria' => post('categoria'), 'mensaje' => post('mensaje'), 'calificacion' => post('calificacion'),
    ];
    if (!in_array($tipo, ['problema_pedido', 'queja_sugerencia'], true)) { exit('Tipo no válido.'); }
    $tipoError = $tipo;
    $lista = $tipo === 'problema_pedido' ? CAT_PROBLEMA : CAT_SUGERENCIA;

    if ($m = validar_nombre($v['nombre'])) { $errores[] = $m; }
    if ($m = validar_correo($v['correo'])) { $errores[] = $m; }
    if (!in_array($v['categoria'], $lista, true)) { $errores[] = 'Elige una categoría de la lista.'; }
    $len = mb_strlen($v['mensaje']);
    if ($len < 10 || $len > 1000) { $errores[] = 'El mensaje debe tener entre 10 y 1000 caracteres.'; }

    $ticket = null;
    $cal = null;
    if ($tipo === 'problema_pedido') {
        $ticket = strtoupper(preg_replace('/[^A-Za-z0-9#]/', '', $v['ticket']));
        if ($ticket === '' || strlen($ticket) > 20) { $errores[] = 'Escribe el número o código de tu pedido.'; }
    } else {
        $cal = (int) $v['calificacion'];
        if ($cal < 1 || $cal > 5) { $errores[] = 'Elige una calificación de 1 a 5.'; }
    }

    if (!$errores) {
        ejecutar('INSERT INTO mensajes_contacto (tipo, nombre, correo, ticket_pedido, categoria, mensaje, calificacion)
                  VALUES (?, ?, ?, ?, ?, ?, ?)', 'ssssssi',
            [$tipo, $v['nombre'], $v['correo'], $ticket, $v['categoria'], $v['mensaje'], $cal]);
        flash('ok', '¡Gracias! Recibimos tu mensaje y lo revisaremos pronto.');
        redirigir('contacto.php');
    }
}

function error_de(string $tipo, string $actual, array $errores): void
{
    if ($tipo !== $actual) { return; }
    foreach ($errores as $m) { echo '<p class="aviso aviso-error" role="alert">' . e($m) . '</p>'; }
}

encabezado('Contacto', 'contacto');
?>
<section class="seccion">
    <h1>Contacto</h1>
    <p>Cuéntanos qué pasó con tu pedido o cómo podemos mejorar.</p>
    <?= flash_mostrar() ?>

    <div class="dos-columnas dos-columnas-alto">
        <form class="formulario" method="post" id="problema">
            <h2>Problema con mi pedido</h2>
            <?php error_de('problema_pedido', $tipoError, $errores); $f = $tipoError === 'problema_pedido'; ?>
            <?= csrf_campo() ?>
            <input type="hidden" name="tipo" value="problema_pedido">
            <label for="p-nombre">Nombre</label>
            <input id="p-nombre" name="nombre" type="text" required maxlength="100" value="<?= e($f ? $v['nombre'] : ($u['nombre'] ?? '')) ?>">
            <label for="p-correo">Correo</label>
            <input id="p-correo" name="correo" type="email" required maxlength="120" value="<?= e($f ? $v['correo'] : ($u['correo'] ?? '')) ?>">
            <label for="p-ticket">Número o código del pedido</label>
            <input id="p-ticket" name="ticket" type="text" required maxlength="20" value="<?= e($f ? $v['ticket'] : '') ?>">
            <label for="p-cat">¿Qué pasó?</label>
            <select id="p-cat" name="categoria" required>
                <option value="">Elige una opción</option>
                <?php foreach (CAT_PROBLEMA as $c) { ?><option<?= $f && $v['categoria'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php } ?>
            </select>
            <label for="p-msg">Mensaje</label>
            <textarea id="p-msg" name="mensaje" rows="4" required minlength="10" maxlength="1000"><?= e($f ? $v['mensaje'] : '') ?></textarea>
            <button class="btn" type="submit">Enviar</button>
        </form>

        <form class="formulario" method="post" id="sugerencia">
            <h2>Quejas y sugerencias</h2>
            <?php error_de('queja_sugerencia', $tipoError, $errores); $f = $tipoError === 'queja_sugerencia'; ?>
            <?= csrf_campo() ?>
            <input type="hidden" name="tipo" value="queja_sugerencia">
            <label for="s-nombre">Nombre</label>
            <input id="s-nombre" name="nombre" type="text" required maxlength="100" value="<?= e($f ? $v['nombre'] : ($u['nombre'] ?? '')) ?>">
            <label for="s-correo">Correo</label>
            <input id="s-correo" name="correo" type="email" required maxlength="120" value="<?= e($f ? $v['correo'] : ($u['correo'] ?? '')) ?>">
            <label for="s-cat">Tema</label>
            <select id="s-cat" name="categoria" required>
                <option value="">Elige una opción</option>
                <?php foreach (CAT_SUGERENCIA as $c) { ?><option<?= $f && $v['categoria'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php } ?>
            </select>
            <fieldset class="estrellas">
                <legend>Tu calificación</legend>
                <?php for ($i = 1; $i <= 5; $i++) { ?>
                    <label><input type="radio" name="calificacion" value="<?= $i ?>"<?= $f && (int) $v['calificacion'] === $i ? ' checked' : '' ?>> <?= $i ?></label>
                <?php } ?>
            </fieldset>
            <label for="s-msg">Mensaje</label>
            <textarea id="s-msg" name="mensaje" rows="4" required minlength="10" maxlength="1000"><?= e($f ? $v['mensaje'] : '') ?></textarea>
            <button class="btn" type="submit">Enviar</button>
        </form>
    </div>
</section>
<?php pie(); ?>
