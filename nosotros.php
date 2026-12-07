<?php
require_once __DIR__ . '/includes/layout.php';
encabezado('Nosotros', 'nosotros');
?>
<section class="seccion">
    <h1>Una cafetería hecha por y para la comunidad escolar</h1>
    <div class="dos-columnas">
        <div>
            <p><?= e(SITIO_NOMBRE) ?> nació para que el descanso entre clases rinda: pides desde tu celular, tu bebida se prepara mientras caminas y la recoges sin hacer fila.</p>
            <p>Usamos café de altura, pan horneado cada mañana y un sistema de puntos que premia a quienes nos visitan todos los días.</p>
            <h2>Lo que nos importa</h2>
            <ul>
                <li>Café fresco, molido al momento</li>
                <li>Precios pensados para estudiantes</li>
                <li>Cero filas: pide y recoge</li>
                <li>Cuidado del ambiente: premiamos a quien trae su propio vaso</li>
            </ul>
        </div>
        <figure>
            <video controls preload="metadata" poster="<?= e(logo_url()) ?>" width="640" height="360">
                <source src="media/preparacion.mp4" type="video/mp4">
                Tu navegador no puede reproducir video.
            </video>
            <figcaption>Así preparamos tu café.</figcaption>
            <audio controls preload="none" src="media/ambiente.mp3">Tu navegador no puede reproducir audio.</audio>
            <p class="ayuda">Música de ambiente de la cafetería.</p>
        </figure>
    </div>
</section>

<section class="seccion seccion-oscura">
    <h2>Horario de atención</h2>
    <div class="tabla-scroll">
    <table class="tabla tabla-clara">
        <caption class="solo-lector">Horario de la cafetería</caption>
        <thead><tr><th scope="col">Día</th><th scope="col">Abrimos</th><th scope="col">Cerramos</th><th scope="col">Pedidos en línea</th></tr></thead>
        <tbody>
            <tr><th scope="row">Lunes a viernes</th><td>7:00</td><td>18:00</td><td>Hasta 17:30</td></tr>
            <tr><th scope="row">Sábado</th><td>8:00</td><td>14:00</td><td>Hasta 13:30</td></tr>
            <tr><th scope="row">Domingo</th><td colspan="3">Cerrado</td></tr>
        </tbody>
    </table>
    </div>
</section>

<section class="seccion">
    <h2>Dónde estamos</h2>
    <p>Encuéntranos en <?= e(SITIO_CIUDAD) ?>.</p>
    <div class="mapa">
        <iframe title="Mapa de ubicación de la cafetería" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps?q=Puebla,+Puebla,+M%C3%A9xico&amp;output=embed"></iframe>
    </div>
</section>
<?php pie(); ?>
