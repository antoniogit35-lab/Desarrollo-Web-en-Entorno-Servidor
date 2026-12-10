<?php
require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

requerirRol(['cliente']);

$idCliente = (int) $_SESSION['id'];
$hoy = date('Y-m-d');

$mes  = (int) ($_GET['mes'] ?? date('n'));
$anio = (int) ($_GET['anio'] ?? date('Y'));
if ($mes < 1 || $mes > 12) $mes = (int) date('n');
if ($anio < 2000 || $anio > 2100) $anio = (int) date('Y');

$primerDia    = mktime(0, 0, 0, $mes, 1, $anio);
$diasMes      = (int) date('t', $primerDia);
$huecosInicio = (int) date('N', $primerDia) - 1;

$mesAnterior   = $mes === 1 ? 12 : $mes - 1;
$anioAnterior  = $mes === 1 ? $anio - 1 : $anio;
$mesSiguiente  = $mes === 12 ? 1 : $mes + 1;
$anioSiguiente = $mes === 12 ? $anio + 1 : $anio;

$citasMes = citasEntreFechas(
    $db,
    sprintf('%04d-%02d-01', $anio, $mes),
    sprintf('%04d-%02d-%02d', $anio, $mes, $diasMes),
    $idCliente
);

$citasPorDia = [];
foreach ($citasMes as $c) {
    $citasPorDia[(int) substr($c['fecha'], 8, 2)][] = $c;
}

$diaSeleccionado = trim($_GET['dia'] ?? '');
if (!esFechaValida($diaSeleccionado)) $diaSeleccionado = '';
$citasDia = $diaSeleccionado !== '' ? citasDelDia($db, $diaSeleccionado, $idCliente) : [];

function tablaMisCitas(array $citas, string $hoy): void {
    ?>
    <table>
        <thead>
            <tr><th>Fecha</th><th>Hora</th><th>Servicio</th><th>Estado</th></tr>
        </thead>
        <tbody>
            <?php foreach ($citas as $cita): ?>
                <tr>
                    <td><?= escapar(formatearFecha($cita['fecha'])) ?></td>
                    <td><?= escapar(formatearHora($cita['hora'])) ?></td>
                    <td><?= escapar($cita['servicio']) ?></td>
                    <td><?= $cita['fecha'] >= $hoy ? 'Próxima' : 'Realizada' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

function calendarioMisCitas(int $mes, int $anio, int $diasMes, int $huecos,
                            array $citasPorDia, string $hoy, string $seleccionado): void {
    ?>
    <table class="calendario">
        <thead>
            <tr>
                <th>Lun</th><th>Mar</th><th>Mié</th><th>Jue</th>
                <th>Vie</th><th>Sáb</th><th>Dom</th>
            </tr>
        </thead>
        <tbody>
            <tr>
            <?php
            for ($i = 0; $i < $huecos; $i++) echo '<td class="vacio"></td>';
            $columna = $huecos;

            for ($dia = 1; $dia <= $diasMes; $dia++) {
                if ($columna === 7) { echo '</tr><tr>'; $columna = 0; }

                $fechaDia = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
                $cantidad = isset($citasPorDia[$dia]) ? count($citasPorDia[$dia]) : 0;

                $clases = [];
                if ($cantidad > 0) $clases[] = 'con-citas';
                if ($fechaDia === $hoy) $clases[] = 'hoy';
                if ($fechaDia === $seleccionado) $clases[] = 'seleccionado';

                echo '<td class="' . implode(' ', $clases) . '">';
                echo '<a href="mis_citas.php?mes=' . $mes . '&anio=' . $anio . '&dia=' . $fechaDia . '">';
                echo '<strong>' . $dia . '</strong>';
                if ($cantidad > 0) {
                    echo '<small>' . $cantidad . ($cantidad === 1 ? ' cita' : ' citas') . '</small>';
                }
                echo '</a></td>';
                $columna++;
            }

            while ($columna < 7) { echo '<td class="vacio"></td>'; $columna++; }
            ?>
            </tr>
        </tbody>
    </table>
    <?php
}

mostrarCabecera('Mis citas');
?>

<h2>Mis citas</h2>

<section>
    <h3>Calendario</h3>

    <p class="navegacion-mes">
        <a href="mis_citas.php?mes=<?= $mesAnterior ?>&anio=<?= $anioAnterior ?>">&laquo; Mes anterior</a>
        <strong><?= escapar(nombreMes($mes)) ?> <?= $anio ?></strong>
        <a href="mis_citas.php?mes=<?= $mesSiguiente ?>&anio=<?= $anioSiguiente ?>">Mes siguiente &raquo;</a>
    </p>

    <?php calendarioMisCitas($mes, $anio, $diasMes, $huecosInicio, $citasPorDia, $hoy, $diaSeleccionado); ?>

    <p><small>Los días con citas aparecen resaltados. Pulsa un día para ver sus citas.</small></p>
</section>

<?php if ($diaSeleccionado !== ''): ?>
<section>
    <h3>Citas del <?= escapar(formatearFecha($diaSeleccionado)) ?></h3>
    <?php if (empty($citasDia)): ?>
        <p class="mensaje mensaje-info">No tienes citas ese día.</p>
    <?php else: ?>
        <?php tablaMisCitas($citasDia, $hoy); ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<section>
    <h3>Mis citas de <?= escapar(nombreMes($mes)) ?> <?= $anio ?></h3>
    <?php if (empty($citasMes)): ?>
        <p class="mensaje mensaje-info">No tienes citas este mes.</p>
    <?php else: ?>
        <?php tablaMisCitas($citasMes, $hoy); ?>
    <?php endif; ?>
</section>

<?php mostrarPie();