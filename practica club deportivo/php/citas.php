<?php
/**
 * citas.php
 * 
 * Gestión de citas del Club de Taekwondo Nonote.
 * 
 * Permite:
 * - Ver un calendario mensual con las citas.
 * - Crear nuevas citas.
 * - Buscar citas por socio, servicio o fecha.
 * - Cancelar y borrar citas futuras.
 * 
 * Reglas:
 * - No se pueden crear citas en fechas pasadas.
 * - No se pueden borrar citas del día actual.
 * - No se pueden modificar citas.
 */

// Incluimos la conexión a la base de datos.
require_once 'conexion.php';

// Incluimos las funciones comunes.
require_once 'funciones.php';

// Variable para mensajes al usuario.
$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// OBTENER MES Y AÑO ACTUAL O SELECCIONADO
// ============================================================
// Por defecto se muestra el mes actual.
// El usuario puede navegar a meses anteriores o posteriores.

$mes = (int) ($_GET['mes'] ?? date('n'));
$anio = (int) ($_GET['anio'] ?? date('Y'));

// Validamos que el mes esté entre 1 y 12.
if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}

// Validamos que el año sea razonable.
if ($anio < 2000 || $anio > 2100) {
    $anio = (int) date('Y');
}

// Calculamos el primer día del mes.
$primerDia = mktime(0, 0, 0, $mes, 1, $anio);

// Calculamos el número de días del mes.
$diasMes = (int) date('t', $primerDia);

// Calculamos el día de la semana del primer día.
// 0 = domingo, 1 = lunes, etc.
$diaSemana = (int) date('w', $primerDia);

// Calculamos mes anterior y siguiente.
$mesAnterior = $mes - 1;
$anioAnterior = $anio;

if ($mesAnterior < 1) {
    $mesAnterior = 12;
    $anioAnterior = $anio - 1;
}

$mesSiguiente = $mes + 1;
$anioSiguiente = $anio;

if ($mesSiguiente > 12) {
    $mesSiguiente = 1;
    $anioSiguiente = $anio + 1;
}

// ============================================================
// INSERTAR NUEVA CITA
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'insertar') {

    // Recogemos los datos del formulario.
    $socio = (int) ($_POST['socio'] ?? 0);
    $servicio = (int) ($_POST['servicio'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');

    // Fecha actual para comparar.
    $fechaActual = date('Y-m-d');

    // Comprobamos que los campos sean válidos.
    if ($socio <= 0 || $servicio <= 0 || $fecha === '' || $hora === '') {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } elseif ($fecha < $fechaActual) {
        $mensaje = 'No se puede crear una cita en una fecha pasada.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Comprobamos que el socio no tenga ya una cita
            // en la misma fecha y hora.
            $consultaComprobar = $db->prepare("
                SELECT COUNT(*) AS total
                FROM citas
                WHERE socio = ?
                AND fecha = ?
                AND hora = ?
            ");

            $consultaComprobar->bind_param(
                'iss',
                $socio,
                $fecha,
                $hora
            );

            $consultaComprobar->execute();
            $resultadoComprobar = $consultaComprobar->get_result();
            $filaComprobar = $resultadoComprobar->fetch_assoc();

            $totalCitas = (int) $filaComprobar['total'];

            $resultadoComprobar->free();
            $consultaComprobar->close();

            if ($totalCitas > 0) {
                $mensaje = 'Ese socio ya tiene una cita en esa fecha y hora.';
                $tipoMensaje = 'error';

            } else {

                // Consulta preparada para insertar una cita.
                $consulta = $db->prepare("
                    INSERT INTO citas
                    (socio, servicio, fecha, hora)
                    VALUES (?, ?, ?, ?)
                ");

                // i = integer, i = integer, s = string, s = string
                $consulta->bind_param(
                    'iiss',
                    $socio,
                    $servicio,
                    $fecha,
                    $hora
                );

                // Ejecutamos la consulta.
                $consulta->execute();

                $mensaje = 'Cita creada correctamente.';
                $tipoMensaje = 'correcto';

                // Cerramos la consulta.
                $consulta->close();
            }

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido crear la cita.';
            $tipoMensaje = 'error';

            error_log('Error al insertar cita: ' . $error->getMessage());
        }
    }
}

// ============================================================
// CANCELAR Y BORRAR CITA
// ============================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'borrar') {

    $idBorrar = (int) ($_GET['id'] ?? 0);

    if ($idBorrar <= 0) {
        $mensaje = 'Cita no válida.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Buscamos la cita para comprobar su fecha.
            $consultaBuscar = $db->prepare("
                SELECT fecha
                FROM citas
                WHERE id = ?
            ");

            $consultaBuscar->bind_param('i', $idBorrar);
            $consultaBuscar->execute();

            $resultadoBuscar = $consultaBuscar->get_result();
            $cita = $resultadoBuscar->fetch_assoc();

            $resultadoBuscar->free();
            $consultaBuscar->close();

            if (!$cita) {
                $mensaje = 'La cita no existe.';
                $tipoMensaje = 'error';

            } elseif ($cita['fecha'] <= date('Y-m-d')) {
                $mensaje = 'Solo se pueden borrar citas futuras.';
                $tipoMensaje = 'error';

            } else {

                // Consulta preparada para borrar la cita.
                $consultaBorrar = $db->prepare("
                    DELETE FROM citas
                    WHERE id = ?
                ");

                $consultaBorrar->bind_param('i', $idBorrar);
                $consultaBorrar->execute();

                $mensaje = 'Cita cancelada y borrada correctamente.';
                $tipoMensaje = 'correcto';

                $consultaBorrar->close();
            }

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido borrar la cita.';
            $tipoMensaje = 'error';

            error_log('Error al borrar cita: ' . $error->getMessage());
        }
    }
}

// ============================================================
// BUSCAR CITAS
// ============================================================
// La búsqueda puede ser por nombre del socio,
// nombre del servicio o fecha de la cita.

$textoBusqueda = trim($_GET['busqueda'] ?? '');

if ($textoBusqueda !== '') {

    // Preparamos el patrón para búsqueda parcial.
    $patron = '%' . $textoBusqueda . '%';

    $consultaBusqueda = $db->prepare("
        SELECT c.id, c.fecha, c.hora, s.nombre AS socio, sv.descripcion AS servicio
        FROM citas c
        INNER JOIN socio s ON c.socio = s.id
        INNER JOIN servicio sv ON c.servicio = sv.id
        WHERE s.nombre LIKE ?
        OR sv.descripcion LIKE ?
        OR c.fecha = ?
        ORDER BY c.fecha ASC, c.hora ASC
    ");

    $consultaBusqueda->bind_param(
        'sss',
        $patron,
        $patron,
        $textoBusqueda
    );

    $consultaBusqueda->execute();
    $resultadoBusqueda = $consultaBusqueda->get_result();
}

// ============================================================
// OBTENER CITAS DEL MES
// ============================================================
// Obtenemos todas las citas del mes seleccionado
// para poder mostrarlas en el calendario.

$consultaCitasMes = $db->prepare("
    SELECT c.id, c.fecha, c.hora, s.nombre AS socio, sv.descripcion AS servicio
    FROM citas c
    INNER JOIN socio s ON c.socio = s.id
    INNER JOIN servicio sv ON c.servicio = sv.id
    WHERE YEAR(c.fecha) = ?
    AND MONTH(c.fecha) = ?
    ORDER BY c.fecha ASC, c.hora ASC
");

$consultaCitasMes->bind_param('ii', $anio, $mes);
$consultaCitasMes->execute();

$resultadoCitasMes = $consultaCitasMes->get_result();

// Guardamos las citas en un array indexado por día.
$citasPorDia = [];

while ($cita = $resultadoCitasMes->fetch_assoc()) {
    $dia = (int) date('j', strtotime($cita['fecha']));
    $citasPorDia[$dia][] = $cita;
}

$resultadoCitasMes->free();
$consultaCitasMes->close();

// ============================================================
// OBTENER SOCIOS Y SERVICIOS PARA EL FORMULARIO
// ============================================================
// Necesitamos las listas de socios y servicios
// para poder crear nuevas citas.

$consultaSocios = $db->prepare("
    SELECT id, nombre
    FROM socio
    ORDER BY nombre ASC
");

$consultaSocios->execute();
$resultadoSocios = $consultaSocios->get_result();

$consultaServicios = $db->prepare("
    SELECT id, descripcion
    FROM servicio
    ORDER BY descripcion ASC
");

$consultaServicios->execute();
$resultadoServicios = $consultaServicios->get_result();

// Mostramos la cabecera común.
mostrarCabecera('Citas');
?>

<h2>Gestión de citas</h2>

<?php
// Mostramos el mensaje si existe.
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Navegación del calendario -->
<section>
    <h3>Calendario de citas</h3>

    <p>
        <a href="citas.php?mes=<?= $mesAnterior ?>&anio=<?= $anioAnterior ?>">
            &laquo; Mes anterior
        </a>

        <strong>
            <?= date('F Y', $primerDia) ?>
        </strong>

        <a href="citas.php?mes=<?= $mesSiguiente ?>&anio=<?= $anioSiguiente ?>">
            Mes siguiente &raquo;
        </a>
    </p>

    <!-- Tabla del calendario -->
    <table>
        <thead>
            <tr>
                <th>Dom</th>
                <th>Lun</th>
                <th>Mar</th>
                <th>Mié</th>
                <th>Jue</th>
                <th>Vie</th>
                <th>Sáb</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <?php
                // Celdas vacías antes del primer día del mes.
                for ($i = 0; $i < $diaSemana; $i++) {
                    echo '<td></td>';
                }

                // Recorremos todos los días del mes.
                for ($dia = 1; $dia <= $diasMes; $dia++) {

                    // Si es domingo, cerramos y abrimos fila nueva.
                    if ($diaSemana === 7) {
                        echo '</tr><tr>';
                        $diaSemana = 0;
                    }

                    // Fecha completa del día.
                    $fechaDia = sprintf(
                        '%04d-%02d-%02d',
                        $anio,
                        $mes,
                        $dia
                    );

                    // Comprobamos si hay citas ese día.
                    $tieneCitas = isset($citasPorDia[$dia]);

                    echo '<td>';

                    echo '<strong>' . $dia . '</strong>';

                    if ($tieneCitas) {
                        echo '<br><small>Citas: ' . count($citasPorDia[$dia]) . '</small>';
                    }

                    echo '</td>';

                    $diaSemana++;
                }

                // Celdas vacías al final del mes.
                while ($diaSemana < 7) {
                    echo '<td></td>';
                    $diaSemana++;
                }
                ?>
            </tr>
        </tbody>
    </table>
</section>

<!-- Citas del mes -->
<section>
    <h3>Citas del mes</h3>

    <?php if (empty($citasPorDia)): ?>
        <p class="mensaje mensaje-info">
            No hay citas en este mes.
        </p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Socio</th>
                    <th>Servicio</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($citasPorDia as $dia => $citas): ?>
                    <?php foreach ($citas as $cita): ?>
                        <tr>
                            <td><?= escapar($cita['fecha']) ?></td>
                            <td><?= escapar($cita['hora']) ?></td>
                            <td><?= escapar($cita['socio']) ?></td>
                            <td><?= escapar($cita['servicio']) ?></td>

                            <td>
                                <?php if ($cita['fecha'] > date('Y-m-d')): ?>
                                    <a href="citas.php?accion=borrar&id=<?= (int) $cita['id'] ?>">
                                        Cancelar y borrar
                                    </a>
                                <?php else: ?>
                                    <small>No se puede borrar</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</section>

<?php
// ============================================================
// RESULTADO DE BÚSQUEDA
// ============================================================
?>

<?php if ($textoBusqueda !== ''): ?>
    <section>
        <h3>Resultados de la búsqueda</h3>

        <?php if ($resultadoBusqueda->num_rows === 0): ?>
            <p class="mensaje mensaje-info">
                No se han encontrado citas.
            </p>
        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Socio</th>
                        <th>Servicio</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($cita = $resultadoBusqueda->fetch_assoc()): ?>
                        <tr>
                            <td><?= escapar($cita['fecha']) ?></td>
                            <td><?= escapar($cita['hora']) ?></td>
                            <td><?= escapar($cita['socio']) ?></td>
                            <td><?= escapar($cita['servicio']) ?></td>

                            <td>
                                <?php if ($cita['fecha'] > date('Y-m-d')): ?>
                                    <a href="citas.php?accion=borrar&id=<?= (int) $cita['id'] ?>">
                                        Cancelar y borrar
                                    </a>
                                <?php else: ?>
                                    <small>No se puede borrar</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

        <?php endif; ?>
    </section>

<?php endif; ?>

<?php
// Liberamos el resultado de búsqueda si existe.
if (isset($resultadoBusqueda)) {
    $resultadoBusqueda->free();
    $consultaBusqueda->close();
}
?>

<!-- Formulario de búsqueda -->
<section>
    <h3>Buscar citas</h3>

    <form method="get" action="citas.php">
        <label for="busqueda">
            Buscar por nombre de socio, servicio o fecha
        </label>

        <input 
            type="text" 
            id="busqueda" 
            name="busqueda" 
            value="<?= escapar($textoBusqueda) ?>"
        >

        <button type="submit">Buscar</button>
    </form>
</section>

<!-- Formulario para crear cita -->
<section>
    <h3>Crear nueva cita</h3>

    <form method="post" action="citas.php">

        <!-- Campo oculto para saber qué acción realizar -->
        <input 
            type="hidden" 
            name="accion" 
            value="insertar"
        >

        <label for="socio">Socio</label>
        <select id="socio" name="socio" required>
            <option value="">Selecciona un socio</option>

            <?php while ($socio = $resultadoSocios->fetch_assoc()): ?>
                <option value="<?= (int) $socio['id'] ?>">
                    <?= escapar($socio['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="servicio">Servicio</label>
        <select id="servicio" name="servicio" required>
            <option value="">Selecciona un servicio</option>

            <?php while ($servicio = $resultadoServicios->fetch_assoc()): ?>
                <option value="<?= (int) $servicio['id'] ?>">
                    <?= escapar($servicio['descripcion']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="fecha">Fecha</label>
        <input 
            type="date" 
            id="fecha" 
            name="fecha" 
            required
        >

        <label for="hora">Hora</label>
        <input 
            type="time" 
            id="hora" 
            name="hora" 
            required
        >

        <button type="submit">Crear cita</button>
    </form>
</section>

<?php
// Liberamos los resultados y cerramos las consultas.
$resultadoSocios->free();
$consultaSocios->close();

$resultadoServicios->free();
$consultaServicios->close();

// Mostramos el pie de página común.
mostrarPie();