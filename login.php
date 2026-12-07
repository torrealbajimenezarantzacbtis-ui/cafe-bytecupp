<?php
require_once __DIR__ . '/includes/layout.php';

if ($u = usuario_actual()) { redirigir($u['rol'] === 'admin' ? 'admin/dashboard.php' : 'cuenta.php'); }

$error = '';
$correo = '';
const MAX_INTENTOS = 5;
const BLOQUEO_SEG  = 60;

if (es_post()) {
    csrf_verificar();
    $correo = strtolower(post('correo'));
    $pass = (string) ($_POST['password'] ?? '');

    // Límite de intentos fallidos por sesión (protege contra adivinar contraseñas)
    $bloqueado = ($_SESSION['bloqueo_hasta'] ?? 0) > time();
    if ($bloqueado) {
        $error = 'Demasiados intentos. Espera ' . ($_SESSION['bloqueo_hasta'] - time()) . ' segundos.';
    } else {
        $cuenta = fila('SELECT id_usuario, password_hash, rol FROM usuarios WHERE correo = ?', 's', [$correo]);
        if ($cuenta && password_verify($pass, $cuenta['password_hash'])) {
            if (password_needs_rehash($cuenta['password_hash'], PASSWORD_DEFAULT)) {
                ejecutar('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?', 'si',
                    [password_hash($pass, PASSWORD_DEFAULT), (int) $cuenta['id_usuario']]);
            }
            unset($_SESSION['intentos'], $_SESSION['bloqueo_hasta']);
            iniciar_sesion((int) $cuenta['id_usuario']);
            redirigir($cuenta['rol'] === 'admin' ? 'admin/dashboard.php' : 'cuenta.php');
        }
        $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
        if ($_SESSION['intentos'] >= MAX_INTENTOS) {
            $_SESSION['bloqueo_hasta'] = time() + BLOQUEO_SEG;
            $_SESSION['intentos'] = 0;
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}

encabezado('Iniciar sesión', 'login');
?>
<section class="seccion seccion-angosta">
    <h1>Inicia sesión</h1>
    <?= flash_mostrar() ?>
    <?php if ($error) { ?><p class="aviso aviso-error" role="alert"><?= e($error) ?></p><?php } ?>

    <form class="formulario" method="post">
        <?= csrf_campo() ?>
        <label for="correo">Correo electrónico</label>
        <input id="correo" name="correo" type="email" value="<?= e($correo) ?>" required autocomplete="email">

        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <button class="btn btn-grande" type="submit">Entrar</button>
    </form>
    <p>¿Aún no tienes cuenta? <a href="registro.php">Regístrate gratis</a></p>
</section>
<?php pie(); ?>
