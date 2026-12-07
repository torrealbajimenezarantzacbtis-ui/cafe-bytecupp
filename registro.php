<?php
require_once __DIR__ . '/includes/layout.php';

if (usuario_actual()) { redirigir('cuenta.php'); }

$errores = [];
$datos = ['nombre' => '', 'correo' => ''];

if (es_post()) {
    csrf_verificar();
    $datos['nombre'] = post('nombre');
    $datos['correo'] = strtolower(post('correo'));
    $pass = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    if ($m = validar_nombre($datos['nombre'])) { $errores[] = $m; }
    if ($m = validar_correo($datos['correo'])) { $errores[] = $m; }
    if ($m = validar_password($pass)) { $errores[] = $m; }
    if ($pass !== $pass2) { $errores[] = 'Las contraseñas no coinciden.'; }

    if (!$errores && fila('SELECT 1 AS x FROM usuarios WHERE correo = ?', 's', [$datos['correo']])) {
        $errores[] = 'Ese correo ya tiene una cuenta. Inicia sesión.';
    }

    if (!$errores) {
        // La contraseña se guarda cifrada (bcrypt), nunca en texto plano.
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        ejecutar('INSERT INTO usuarios (nombre, correo, password_hash, rol, puntos) VALUES (?, ?, ?, "cliente", ?)',
            'sssi', [$datos['nombre'], $datos['correo'], $hash, PUNTOS_BIENVENIDA]);
        iniciar_sesion(ultimo_id());
        flash('ok', '¡Cuenta creada! Tienes ' . PUNTOS_BIENVENIDA . ' puntos y ' . DESC_BIENVENIDA . '% de descuento en tu primer pedido.');
        redirigir('cuenta.php');
    }
}

encabezado('Crear cuenta', 'login');
?>
<section class="seccion seccion-angosta">
    <h1>Crea tu cuenta</h1>
    <p>Empiezas con <?= PUNTOS_BIENVENIDA ?> puntos y <?= DESC_BIENVENIDA ?>% de descuento en tu primer pedido.</p>
    <?php foreach ($errores as $m) { ?><p class="aviso aviso-error" role="alert"><?= e($m) ?></p><?php } ?>

    <form class="formulario" method="post" novalidate>
        <?= csrf_campo() ?>
        <label for="nombre">Nombre completo</label>
        <input id="nombre" name="nombre" type="text" value="<?= e($datos['nombre']) ?>" required maxlength="100" autocomplete="name">

        <label for="correo">Correo electrónico</label>
        <input id="correo" name="correo" type="email" value="<?= e($datos['correo']) ?>" required maxlength="120" autocomplete="email">

        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="ayuda-pass">
        <p id="ayuda-pass" class="ayuda">Mínimo 8 caracteres, con letras y números.</p>

        <label for="password2">Repite la contraseña</label>
        <input id="password2" name="password2" type="password" required autocomplete="new-password">

        <button class="btn btn-grande" type="submit">Crear cuenta</button>
    </form>
    <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</section>
<?php pie(); ?>
