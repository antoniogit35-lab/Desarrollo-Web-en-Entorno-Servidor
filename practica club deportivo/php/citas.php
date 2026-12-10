<?php
/**
 * citas.php
 *
 * Gestión de citas del Club de Taekwondo Nonote.
 *
 * - Calendario mensual (mes actual por defecto, navegable).
 * - Citas de un día concreto al pulsar sobre él.
 * - Nueva cita (no en fechas pasadas; un socio no puede tener
 *   dos citas a la misma fecha y hora).
 * - Búsqueda por nombre de socio, servicio y/o fecha.
 * - Cancelar y borrar solo citas futuras (hasta el día anterior).
 * - Las citas no se modifican.
 */

require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

requerirRol(['admin']);

$mensaje = '';
$tipoMensaje = 'info';
$hoy = date('Y-m-d');

// Mes al que saltar tras crear una cita (si procede).
$irAMes = null;

// ============================================================
// ACCIONES POST: crear y borrar
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';

    try {

        if ($accion === 'insertar') {

            $socio    = (int) ($_POST['socio'] ?? 0);
            $servicio = (int) ($_POST['servicio'] ?? 0);
            $fecha    = trim($_POST['fecha'] ?? '');
            $hora     = trim($_POST['hora'] ?? '');

            if ($socio <= 0 || $servicio <= 0 || !esFechaValida($fecha) || !esHoraValida($hora)) {
                $mensaje = 'Debes rellenar correctamente todos los campos.';
                $tipoMensaje = 'error';

            } elseif ($fecha < $hoy) {
                $mensaje = 'No se puede crear una cita en una fecha pasada.';
                $tipoMensaje = 'error';

            } elseif (socioTieneCita($db, $socio, $fecha, $hora)) {
                $mensaje = 'Ese socio ya tiene una cita en esa fecha y hora.';
                $tipoMensaje = 'error';

            } else {
                insertarCita($db, $socio, $servicio, $fecha, $hora);
                $mensaje = 'Cita creada correctamente.';
                $tipoMensaje = 'correcto';

                // Mostramos el mes de la cita recién creada.
                $irAMes = [(int) substr($fecha, 5, 2), (int) substr($fecha, 0, 4)];
            }

        } elseif ($accion === 'borrar') {

            $id = (int) ($_POST['id'] ?? 0);
            $cita = $id > 0 ? obtenerCita($db, $id) : null;

            if (!$cita) {
                $mensaje = 'La cita no existe.';
                $tipoMensaje = 'error';

            } elseif ($cita['fecha'] <= $hoy) {
                // Solo se cancela con antelación: hasta el día anterior.
                $mensaje = 'Solo se pueden borrar citas de fechas futuras (hasta el día anterior).';
                $tipoMensaje = 'error';

            } else {
                borrarCita($db, $id);
                $mensaje = 'Cita cancelada y borrada correctamente.';
                $tipoMensaje = 'correcto';
            }
        }

    } catch (mysqli_sql_exception $error) {
        $mensaje = 'No se ha podido completar la operación.';
        $tipoMensaje = 'error';
        error_log('Error en citas: ' . $error->getMessage());
    }
}

// ============================================================
// MES MOSTRADO EN EL CALENDARIO
// ============================================================
if ($irAMes !== null) {
    [$mes, $anio] = $irAMes;
} else {
    $mes  = (int) ($_GET['mes'] ?? date('n'));
    $anio = (int) ($_GET['anio'] ?? date('Y'));
}

if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}
if ($anio < 2000 || $anio > 2100) {
    $anio = (int) date('Y');
}

$primerDia   = mktime(0, 0, 0, $mes, 1, $anio);
$diasMes     = (int) date('t', $primerDia);
$huecosInicio = (int) date('N', $primerDia) - 1; // semana empieza en lunes

$mesAnterior  = $mes === 1 ? 12 : $mes - 1;
$anioAnterior = $mes === 1 ? $anio - 1 : $anio;
$mesSiguiente  = $mes === 12 ? 1 : $mes + 1;
$anioSiguiente = $mes === 12 ? $anio + 1 : $anio;

// Citas del mes, agrupadas por día.
$citasMes = citasEntreFechas(
    $db,
    sprintf('%04d-%02d-01', $anio, $mes),
    sprintf('%04d-%02d-%02d', $anio, $mes, $diasMes)
);

$citasPorDia = [];
foreach ($citasMes as $c) {
    $citasPorDia[(int) substr($c['fecha'], 8, 2)][] = $c;
}

// ============================================================
// DÍA SELECCIONADO Y BÚSQUEDA
// ============================================================
$diaSeleccionado = trim($_GET['dia'] ?? '');
if (!esFechaValida($diaSeleccionado)) {
    $diaSeleccionado = '';
}
$citasDia = $diaSeleccionado !== '' ? citasDelDia($db, $diaSeleccionado) : [];

$buscando = isset($_GET['buscar']);
$bSocio    = trim($_GET['b_socio'] ?? '');
$bServicio = trim($_GET['b_servicio'] ?? '');
$bFecha    = trim($_GET['b_fecha'] ?? '');
$resultadoBusqueda = [];

if ($buscando) {
    if ($bSocio === '' && $bServicio === '' && $bFecha === '') {
        $mensaje = 'Rellena al menos un campo para buscar.';
        $tipoMensaje = 'info';
        $buscando = false;
    } elseif ($bFecha !== '' && !esFechaValida($bFecha)) {
        $mensaje = 'La fecha de búsqueda no es válida.';
        $tipoMensaje = 'error';
        $buscando = false;
    } else {
        $resultadoBusqueda = buscarCitas($db, $bSocio, $bServicio, $bFecha);
    }
}

// Datos para los desplegables del formulario.
$listaSocios = listarSociosSelect($db);
$listaServicios = listarServiciosSelect($db);

// ============================================================
// FUNCIONES DE PRESENTACIÓN
// ============================================================

/**
 * Muestra una tabla de citas. El botón de borrar solo aparece
 * en citas de fechas futuras.
 */
function mostrarTablaCitas(array $citas, string $hoy, int $mes, int $anio): void {
    ?>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Socio</th>
                <th>Teléfono</th>
                <th>Servicio</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($citas as $cita): ?>
                <tr>
                    <td><?= escapar(formatearFecha($cita['fecha'])) ?></td>
                    <td><?= escapar(formatearHora($cita['hora'])) ?></td>
                    <td><?= escapar($cita['socio']) ?></td>
                    <td><?= escapar($cita['telefono']) ?></td>
                    <td><?= escapar($cita['servicio']) ?></td>
                    <td>
                        <?php if ($cita['fecha'] > $hoy): ?>
                            <form method="post"
                                  action="citas.php?mes=<?= $mes ?>&anio=<?= $anio ?>"
                                  class="form-inline"
                                  onsubmit="return confirm('¿Cancelar y borrar esta cita?');">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= (int) $cita['id'] ?>">
                                <button type="submit">Cancelar y borrar</button>
                            </form>
                        <?php else: ?>
                            <small>No se puede borrar</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

/**
 * Dibuja el calendario del mes. Los días con citas se resaltan
 * y todos los días son enlaces para ver sus citas.
 */
function mostrarCalendario(int $mes, int $anio, int $diasMes, int $huecosInicio,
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
            for ($i = 0; $i < $huecosInicio; $i++) {
                echo '<td class="vacio"></td>';
            }

            $columna = $huecosInicio;

            for ($dia = 1; $dia <= $diasMes; $dia++) {

                if ($columna === 7) {
                    echo '</tr><tr>';
                    $columna = 0;
                }

                $fechaDia = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
                $cantidad = isset($citasPorDia[$dia]) ? count($citasPorDia[$dia]) : 0;

                $clases = [];
                if ($cantidad > 0) {
                    $clases[] = 'con-citas';
                }
                if ($fechaDia === $hoy) {
                    $clases[] = 'hoy';
                }
                if ($fechaDia === $seleccionado) {
                    $clases[] = 'seleccionado';
                }

                echo '<td class="' . implode(' ', $clases) . '">';
                echo '<a href="citas.php?mes=' . $mes . '&anio=' . $anio . '&dia=' . $fechaDia . '">';
                echo '<strong>' . $dia . '</strong>';
                if ($cantidad > 0) {
                    echo '<small>' . $cantidad . ($cantidad === 1 ? ' cita' : ' citas') . '</small>';
                }
                echo '</a></td>';

                $columna++;
            }

            while ($columna < 7) {
                echo '<td class="vacio"></td>';
                $columna++;
            }
            ?>
            </tr>
        </tbody>
    </table>
    <?php
}

mostrarCabecera('Citas');
?>

<h2>Gestión de citas</h2>

<?php
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Calendario -->
<section>
    <h3>Calendario</h3>

    <p class="navegacion-mes">
        <a href="citas.php?mes=<?= $mesAnterior ?>&anio=<?= $anioAnterior ?>">&laquo; Mes anterior</a>
        <strong><?= escapar(nombreMes($mes)) ?> <?= $anio ?></strong>
        <a href="citas.php?mes=<?= $mesSiguiente ?>&anio=<?= $anioSiguiente ?>">Mes siguiente &raquo;</a>
    </p>

    <?php mostrarCalendario($mes, $anio, $diasMes, $huecosInicio, $citasPorDia, $hoy, $diaSeleccionado); ?>

    <p><small>Los días con citas aparecen resaltados. Pulsa un día para ver sus citas.</small></p>
</section>

<!-- Citas de un día -->
<?php if ($diaSeleccionado !== ''): ?>
    <section>
        <h3>Citas del <?= escapar(formatearFecha($diaSeleccionado)) ?></h3>

        <?php if (empty($citasDia)): ?>
            <p class="mensaje mensaje-info">No hay citas ese día.</p>
        <?php else: ?>
            <?php mostrarTablaCitas($citasDia, $hoy, $mes, $anio); ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<!-- Citas del mes -->
<section>
    <h3>Citas de <?= escapar(nombreMes($mes)) ?> <?= $anio ?></h3>

    <?php if (empty($citasMes)): ?>
        <p class="mensaje mensaje-info">No hay citas en este mes.</p>
    <?php else: ?>
        <?php mostrarTablaCitas($citasMes, $hoy, $mes, $anio); ?>
    <?php endif; ?>
</section>

<!-- Búsqueda -->
<section>
    <h3>Buscar citas</h3>

    <form method="get" action="citas.php">
        <input type="hidden" name="buscar" value="1">

        <label for="b_socio">Nombre del socio</label>
        <input type="text" id="b_socio" name="b_socio" value="<?= escapar($bSocio) ?>">

        <label for="b_servicio">Nombre del servicio</label>
        <input type="text" id="b_servicio" name="b_servicio" value="<?= escapar($bServicio) ?>">

        <label for="b_fecha">Fecha</label>
        <input type="date" id="b_fecha" name="b_fecha" value="<?= escapar($bFecha) ?>">

        <button type="submit">Buscar</button>
    </form>

    <?php if ($buscando): ?>
        <h3>Resultados de la búsqueda</h3>

        <?php if (empty($resultadoBusqueda)): ?>
            <p class="mensaje mensaje-info">No se han encontrado citas.</p>
        <?php else: ?>
            <?php mostrarTablaCitas($resultadoBusqueda, $hoy, $mes, $anio); ?>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- Nueva cita -->
<section>
    <h3>Crear nueva cita</h3>

    <form method="post" action="citas.php?mes=<?= $mes ?>&anio=<?= $anio ?>" data-validar="cita">

        <input type="hidden" name="accion" value="insertar">

        <label for="socio">Socio</label>
        <select id="socio" name="socio" required>
            <option value="">Selecciona un socio</option>
            <?php foreach ($listaSocios as $socio): ?>
                <option value="<?= (int) $socio['id'] ?>"><?= escapar($socio['nombre']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="servicio">Servicio</label>
        <select id="servicio" name="servicio" required>
            <option value="">Selecciona un servicio</option>
            <?php foreach ($listaServicios as $servicio): ?>
                <option value="<?= (int) $servicio['id'] ?>"><?= escapar($servicio['descripcion']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" min="<?= $hoy ?>" required>

        <label for="hora">Hora</label>
        <input type="time" id="hora" name="hora" required>

        <button type="submit">Crear cita</button>
    </form>
</section>

<?php
mostrarPie();