<?php
require_once __DIR__ . '/includes/layout.php';

$u = requerir_login();
$id = (int) $u['id_usuario'];
$errores = [];

if (es_post()) {
    csrf_verificar();
    $accion = post('accion');

    /* --- UPDATE: datos personales --- */
    if ($accion === 'datos') {
        $nombre = post('nombre');
        $correo = strtolower(post('correo'));
        if ($m = validar_nombre($nombre)) { $errores[] = $m; }
        if ($m = validar_correo($correo)) { $errores[] = $m; }
        if (!$errores && fila('SELECT 1 AS x FROM usuarios WHERE correo = ? AND id_usuario <> ?', 'si', [$correo, $id])) {
            $errores[] = 'Ese correo ya está en uso por otra cuenta.';
        }
        if (!$errores) {
            ejecutar('UPDATE usuarios SET nombre = ?, correo = ? WHERE id_usuario = ?', 'ssi', [$nombre, $correo, $id]);
            flash('ok', 'Datos actualizados.');
            redirigir('cuenta.php');
        }
    }

    /* --- UPDATE: contraseña (pide la actual) --- */
    if ($accion === 'password') {
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['nueva'] ?? '');
        $hash = fila('SELECT password_hash FROM usuarios WHERE id_usuario = ?', 'i', [$id])['password_hash'];
        if (!password_verify($actual, $hash)) { $errores[] = 'La contraseña actual no es correcta.'; }
        elseif ($m = validar_password($nueva)) { $errores[] = $m; }
        elseif ($nueva !== (string) ($_POST['nueva2'] ?? '')) { $errores[] = 'Las contraseñas nuevas no coinciden.'; }
        if (!$errores) {
            ejecutar('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?', 'si', [password_hash($nueva, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);
            flash('ok', 'Contraseña cambiada.');
            redirigir('cuenta.php');
        }
    }

    /* --- UPDATE: foto de perfil --- */
    if ($accion === 'foto') {
        $r = subir_imagen($_FILES['foto'] ?? [], 'Imagenes/perfiles', 'u' . $id);
        if ($r['ok']) {
            if ($u['foto'] && strpos($u['foto'], 'Imagenes/perfiles/') === 0) { @unlink(__DIR__ . '/' . $u['foto']); }
            ejecutar('UPDATE usuarios SET foto = ? WHERE id_usuario = ?', 'si', [$r['ruta'], $id]);
            flash('ok', 'Foto actualizada.');
            redirigir('cuenta.php');
        }
        $errores[] = $r['error'];
    }

    /* --- Canjear puntos por un bono de descuento --- */
    if ($accion === 'bono') {
        $idx = (int) post('bono');
        $bono = BONOS[$idx] ?? null;
        if (!$bono) {
            $errores[] = 'Bono no válido.';
        } else {
            $db = db();
            $db->begin_transaction();
            $n = ejecutar('UPDATE usuarios SET puntos = puntos - ? WHERE id_usuario = ? AND puntos >= ?', 'iii', [$bono['pts'], $id, $bono['pts']]);
            if ($n === 1) {
                ejecutar('INSERT INTO bonos_reclamados (id_usuario, porcentaje, puntos_costo) VALUES (?, ?, ?)', 'iii', [$id, $bono['pct'], $bono['pts']]);
                $db->commit();
                flash('ok', 'Bono de ' . $bono['pct'] . '% reclamado. Se aplicará en tu próximo pedido.');
                redirigir('cuenta.php');
            }
            $db->rollback();
            $errores[] = 'No tienes puntos suficientes para ese bono.';
        }
    }

    /* --- DELETE: eliminar mi cuenta --- */
    if ($accion === 'eliminar') {
        $hash = fila('SELECT password_hash FROM usuarios WHERE id_usuario = ?', 'i', [$id])['password_hash'];
        if ($id === 1) { $errores[] = 'La cuenta del administrador principal no se puede eliminar.'; }
        elseif (!password_verify((string) ($_POST['confirmar'] ?? ''), $hash)) { $errores[] = 'Contraseña incorrecta: no se eliminó la cuenta.'; }
        else {
            if ($u['foto'] && strpos($u['foto'], 'Imagenes/perfiles/') === 0) { @unlink(__DIR__ . '/' . $u['foto']); }
            ejecutar('DELETE FROM usuarios WHERE id_usuario = ?', 'i', [$id]);
            $_SESSION = [];
            session_regenerate_id(true);
            flash('ok', 'Tu cuenta fue eliminada.');
            redirigir('login.php');
        }
    }
    $u = usuario_actual();
}

$u = fila('SELECT id_usuario, nombre, correo, rol, foto, puntos, fecha_registro FROM usuarios WHERE id_usuario = ?', 'i', [$id]);
$pedidos = filas('SELECT id_pedido, codigo, total, estado, fecha_pedido FROM pedidos
                  WHERE id_usuario = ? ORDER BY fecha_pedido DESC LIMIT 15', 'i', [$id]);
$bonos = filas('SELECT porcentaje, usado, fecha FROM bonos_reclamados WHERE id_usuario = ? ORDER BY fecha DESC', 'i', [$id]);

encabezado('Mi cuenta', 'cuenta');
?>
<section class="seccion">
    <?= flash_mostrar() ?>
    <?php foreach ($errores as $m) { ?><p class="aviso aviso-error" role="alert"><?= e($m) ?></p><?php } ?>

    <div class="perfil">
        <img src="<?= e(foto_url($u['foto'])) ?>" alt="Foto de perfil" width="96" height="96">
        <div>
            <h1><?= e($u['nombre']) ?></h1>
            <p><?= e($u['correo']) ?> · <?= $u['rol'] === 'admin' ? 'Administrador' : 'Cliente' ?></p>
            <p class="puntos"><strong><?= (int) $u['puntos'] ?></strong> puntos</p>
        </div>
        <a class="btn btn-claro" href="logout.php">Cerrar sesión</a>
    </div>

    <div class="dos-columnas dos-columnas-alto">
        <div>
            <h2>Canjear puntos</h2>
            <ul class="lista-bonos">
                <?php foreach (BONOS as $i => $b) { ?>
                    <li>
                        <span><strong><?= $b['pct'] ?>%</strong> de descuento · <?= $b['pts'] ?> puntos</span>
                        <form method="post">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="bono">
                            <input type="hidden" name="bono" value="<?= $i ?>">
                            <button class="btn btn-chico" type="submit"<?= $u['puntos'] < $b['pts'] ? ' disabled' : '' ?>>Reclamar</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
            <?php if ($bonos) { ?>
                <h3>Mis bonos</h3>
                <ul>
                    <?php foreach ($bonos as $b) { ?>
                        <li><?= (int) $b['porcentaje'] ?>% · <?= $b['usado'] ? 'usado' : 'disponible' ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>

        <div>
            <h2>Mis datos</h2>
            <form class="formulario" method="post">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="datos">
                <label for="nombre">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="<?= e($u['nombre']) ?>" required maxlength="100">
                <label for="correo">Correo</label>
                <input id="correo" name="correo" type="email" value="<?= e($u['correo']) ?>" required maxlength="120">
                <button class="btn" type="submit">Guardar datos</button>
            </form>

            <h2>Foto de perfil</h2>
            <form class="formulario" method="post" enctype="multipart/form-data">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="foto">
                <label for="foto">Imagen JPG, PNG o WEBP (máx. 2 MB)</label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                <button class="btn" type="submit">Subir foto</button>
            </form>
        </div>
    </div>

    <h2>Mis pedidos</h2>
    <?php if (!$pedidos) { ?>
        <p class="vacio">Aún no has hecho pedidos. <a href="menu.php">Ver el menú</a></p>
    <?php } else { ?>
        <div class="tabla-scroll">
        <table class="tabla">
            <caption class="solo-lector">Historial de pedidos</caption>
            <thead><tr><th scope="col">Pedido</th><th scope="col">Fecha</th><th scope="col">Total</th><th scope="col">Estado</th></tr></thead>
            <tbody>
            <?php foreach ($pedidos as $p) { ?>
                <tr>
                    <td><a href="pedido.php?c=<?= e($p['codigo']) ?>">#<?= (int) $p['id_pedido'] ?></a></td>
                    <td><?= e($p['fecha_pedido']) ?></td>
                    <td><?= moneda($p['total']) ?></td>
                    <td><?= e(ESTADOS_PEDIDO[$p['estado']] ?? $p['estado']) ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        </div>
    <?php } ?>

    <h2>Cambiar contraseña</h2>
    <form class="formulario" method="post">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="password">
        <label for="actual">Contraseña actual</label>
        <input id="actual" name="actual" type="password" required autocomplete="current-password">
        <label for="nueva">Nueva contraseña</label>
        <input id="nueva" name="nueva" type="password" required minlength="8" autocomplete="new-password">
        <label for="nueva2">Repite la nueva contraseña</label>
        <input id="nueva2" name="nueva2" type="password" required autocomplete="new-password">
        <button class="btn" type="submit">Cambiar contraseña</button>
    </form>

    <?php if ((int) $u['id_usuario'] !== 1) { ?>
    <details class="zona-peligro">
        <summary>Eliminar mi cuenta</summary>
        <form class="formulario" method="post" data-confirmar="¿Seguro que quieres eliminar tu cuenta? No se puede deshacer.">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="eliminar">
            <label for="confirmar">Escribe tu contraseña para confirmar</label>
            <input id="confirmar" name="confirmar" type="password" required autocomplete="current-password">
            <button class="btn btn-peligro" type="submit">Eliminar cuenta definitivamente</button>
        </form>
    </details>
    <?php } ?>
</section>
<?php pie(); ?>
