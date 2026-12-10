<?php
/**
 * consultas.php
 *
 * Todas las consultas a la base de datos de la aplicación.
 * Todas son consultas preparadas. Las funciones lanzan
 * mysqli_sql_exception si algo falla; la página que las llama
 * decide qué mensaje mostrar.
 */

// ============================================================
// FUNCIONES BASE (evitan repetir prepare / bind / execute)
// ============================================================

/**
 * Prepara, vincula y ejecuta una consulta.
 *
 * @param mysqli $db     Conexión.
 * @param string $sql    SQL con marcadores ?.
 * @param string $tipos  Tipos de bind_param ('' si no hay parámetros).
 * @param array  $params Valores, en el mismo orden que los ?.
 * @return mysqli_stmt   Sentencia ya ejecutada.
 */
function ejecutarConsulta(mysqli $db, string $sql, string $tipos = '', array $params = []): mysqli_stmt {
    $stmt = $db->prepare($sql);

    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

/** Ejecuta un SELECT y devuelve todas las filas como array asociativo. */
function obtenerFilas(mysqli $db, string $sql, string $tipos = '', array $params = []): array {
    $stmt = ejecutarConsulta($db, $sql, $tipos, $params);
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $filas;
}

/** Ejecuta un SELECT y devuelve solo la primera fila (o null). */
function obtenerFila(mysqli $db, string $sql, string $tipos = '', array $params = []): ?array {
    $filas = obtenerFilas($db, $sql, $tipos, $params);
    return $filas[0] ?? null;
}

/** Ejecuta INSERT, UPDATE o DELETE y devuelve las filas afectadas. */
function ejecutarEscritura(mysqli $db, string $sql, string $tipos = '', array $params = []): int {
    $stmt = ejecutarConsulta($db, $sql, $tipos, $params);
    $afectadas = $stmt->affected_rows;
    $stmt->close();
    return $afectadas;
}

// ============================================================
// SOCIOS
// ============================================================

/** Lista los socios; si hay texto, busca por nombre o teléfono. */
function listarSocios(mysqli $db, string $busqueda = ''): array {
    $sql = "SELECT id, nombre, dni, edad, usuario, telefono, email, foto FROM socio";

    if ($busqueda === '') {
        return obtenerFilas($db, $sql . " ORDER BY nombre ASC");
    }

    $patron = '%' . $busqueda . '%';
    return obtenerFilas(
        $db,
        $sql . " WHERE nombre LIKE ? OR telefono LIKE ? ORDER BY nombre ASC",
        'ss',
        [$patron, $patron]
    );
}

/** Solo id y nombre: para los desplegables de los formularios. */
function listarSociosSelect(mysqli $db): array {
    return obtenerFilas($db, "SELECT id, nombre FROM socio ORDER BY nombre ASC");
}

function obtenerSocio(mysqli $db, int $id): ?array {
    return obtenerFila(
        $db,
        "SELECT id, nombre, dni, edad, usuario, password, telefono, email, foto, fecha_alta FROM socio WHERE id = ?",
        'i',
        [$id]
    );
}

/** $d = [nombre, edad, usuario, password, telefono, foto] */
function insertarSocio(mysqli $db, array $d): int {
    return ejecutarEscritura(
        $db,
        "INSERT INTO socio (nombre, dni, edad, usuario, password, telefono, email, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        'ssisssss',
        [$d['nombre'], $d['dni'], $d['edad'], $d['usuario'], $d['password'], $d['telefono'], $d['email'], $d['foto']]
    );
}

function modificarSocio(mysqli $db, int $id, array $d): int {
    return ejecutarEscritura(
        $db,
        "UPDATE socio
         SET nombre = ?, dni = ?, edad = ?, usuario = ?, password = ?, telefono = ?, email = ?, foto = ?
         WHERE id = ?",
        'ssisssssi',
        [$d['nombre'], $d['dni'], $d['edad'], $d['usuario'], $d['password'], $d['telefono'], $d['email'], $d['foto'], $id]
    );
}

function modificarDatosCliente(mysqli $db, int $id, string $telefono, string $foto, ?string $hash): int {
    if ($hash !== null) {
        return ejecutarEscritura($db, "UPDATE socio SET telefono = ?, foto = ?, password = ? WHERE id = ?",
            'sssi', [$telefono, $foto, $hash, $id]);
    }
    return ejecutarEscritura($db, "UPDATE socio SET telefono = ?, foto = ? WHERE id = ?",
        'ssi', [$telefono, $foto, $id]);
}

// ============================================================
// SERVICIOS
// ============================================================

/** Lista los servicios; si hay texto, busca por descripción. */
function listarServicios(mysqli $db, string $busqueda = ''): array {
    $sql = "SELECT id, descripcion, duracion, precio FROM servicio";

    if ($busqueda === '') {
        return obtenerFilas($db, $sql . " ORDER BY descripcion ASC");
    }

    return obtenerFilas(
        $db,
        $sql . " WHERE descripcion LIKE ? ORDER BY descripcion ASC",
        's',
        ['%' . $busqueda . '%']
    );
}

function listarServiciosSelect(mysqli $db): array {
    return obtenerFilas($db, "SELECT id, descripcion FROM servicio ORDER BY descripcion ASC");
}

function obtenerServicio(mysqli $db, int $id): ?array {
    return obtenerFila(
        $db,
        "SELECT id, descripcion, duracion, precio FROM servicio WHERE id = ?",
        'i',
        [$id]
    );
}

/** $d = [descripcion, duracion, precio] */
function insertarServicio(mysqli $db, array $d): int {
    return ejecutarEscritura(
        $db,
        "INSERT INTO servicio (descripcion, duracion, precio) VALUES (?, ?, ?)",
        'sid',
        [$d['descripcion'], $d['duracion'], $d['precio']]
    );
}

function modificarServicio(mysqli $db, int $id, array $d): int {
    return ejecutarEscritura(
        $db,
        "UPDATE servicio SET descripcion = ?, duracion = ?, precio = ? WHERE id = ?",
        'sidi',
        [$d['descripcion'], $d['duracion'], $d['precio'], $id]
    );
}

// ============================================================
// TESTIMONIOS
// ============================================================

/** Todos los testimonios, del más reciente al más antiguo. */
function listarTestimonios(mysqli $db): array {
    return obtenerFilas(
        $db,
        "SELECT t.id, t.contenido, t.fecha, s.nombre
         FROM testimonio t
         INNER JOIN socio s ON t.autor = s.id
         ORDER BY t.fecha DESC, t.id DESC"
    );
}

/** Un testimonio al azar (para la página principal). */
function testimonioAleatorio(mysqli $db): ?array {
    return obtenerFila(
        $db,
        "SELECT t.contenido, t.fecha, s.nombre
         FROM testimonio t
         INNER JOIN socio s ON t.autor = s.id
         ORDER BY RAND()
         LIMIT 1"
    );
}

function insertarTestimonio(mysqli $db, int $autor, string $contenido, string $fecha): int {
    return ejecutarEscritura(
        $db,
        "INSERT INTO testimonio (autor, contenido, fecha) VALUES (?, ?, ?)",
        'iss',
        [$autor, $contenido, $fecha]
    );
}

// ============================================================
// NOTICIAS
// ============================================================

/** Últimas noticias YA publicadas (fecha de publicación <= hoy). */
function ultimasNoticias(mysqli $db, int $cantidad): array {
    return obtenerFilas(
        $db,
        "SELECT id, titulo, contenido, imagen, fecha_publicacion
         FROM noticia
         WHERE fecha_publicacion <= CURDATE()
         ORDER BY fecha_publicacion DESC, id DESC
         LIMIT ?",
        'i',
        [$cantidad]
    );
}

function contarNoticias(mysqli $db): int {
    $fila = obtenerFila($db, "SELECT COUNT(*) AS total FROM noticia");
    return (int) $fila['total'];
}

/** Una página del listado de noticias. */
function listarNoticiasPagina(mysqli $db, int $limite, int $desplazamiento): array {
    return obtenerFilas(
        $db,
        "SELECT id, titulo, contenido, imagen, fecha_publicacion
         FROM noticia
         ORDER BY fecha_publicacion DESC, id DESC
         LIMIT ? OFFSET ?",
        'ii',
        [$limite, $desplazamiento]
    );
}

function obtenerNoticia(mysqli $db, int $id): ?array {
    return obtenerFila(
        $db,
        "SELECT id, titulo, contenido, imagen, fecha_publicacion FROM noticia WHERE id = ?",
        'i',
        [$id]
    );
}

/** $d = [titulo, contenido, imagen, fecha_publicacion] */
function insertarNoticia(mysqli $db, array $d): int {
    return ejecutarEscritura(
        $db,
        "INSERT INTO noticia (titulo, contenido, imagen, fecha_publicacion)
         VALUES (?, ?, ?, ?)",
        'ssss',
        [$d['titulo'], $d['contenido'], $d['imagen'], $d['fecha_publicacion']]
    );
}

// ============================================================
// CITAS
// ============================================================

// Consulta base: de cada cita interesa día, hora, socio,
// teléfono del socio y servicio.
const SQL_CITAS = "SELECT c.id, c.fecha, c.hora,
                          s.nombre AS socio, s.telefono,
                          sv.descripcion AS servicio
                   FROM citas c
                   INNER JOIN socio s ON c.socio = s.id
                   INNER JOIN servicio sv ON c.servicio = sv.id";

/** Citas entre dos fechas (ambas incluidas), por ejemplo un mes. */
function citasEntreFechas(mysqli $db, string $desde, string $hasta, ?int $socio = null): array {
    $sql = SQL_CITAS . " WHERE c.fecha BETWEEN ? AND ?";
    $tipos = 'ss';
    $params = [$desde, $hasta];

    if ($socio !== null) {
        $sql .= " AND c.socio = ?";
        $tipos .= 'i';
        $params[] = $socio;
    }

    return obtenerFilas($db, $sql . " ORDER BY c.fecha ASC, c.hora ASC", $tipos, $params);
}

/** Citas de un día concreto. */
function citasDelDia(mysqli $db, string $fecha, ?int $socio = null): array {
    $sql = SQL_CITAS . " WHERE c.fecha = ?";
    $tipos = 's';
    $params = [$fecha];

    if ($socio !== null) {
        $sql .= " AND c.socio = ?";
        $tipos .= 'i';
        $params[] = $socio;
    }

    return obtenerFilas($db, $sql . " ORDER BY c.hora ASC", $tipos, $params);
}

/**
 * Busca citas por nombre de socio, nombre de servicio y/o fecha.
 * Solo se aplican los criterios que no estén vacíos.
 * El SQL se compone con fragmentos fijos; los valores siempre van
 * como parámetros, nunca dentro del texto SQL.
 */
function buscarCitas(mysqli $db, string $socio = '', string $servicio = '', string $fecha = ''): array {
    $condiciones = [];
    $tipos = '';
    $params = [];

    if ($socio !== '') {
        $condiciones[] = 's.nombre LIKE ?';
        $tipos .= 's';
        $params[] = '%' . $socio . '%';
    }
    if ($servicio !== '') {
        $condiciones[] = 'sv.descripcion LIKE ?';
        $tipos .= 's';
        $params[] = '%' . $servicio . '%';
    }
    if ($fecha !== '') {
        $condiciones[] = 'c.fecha = ?';
        $tipos .= 's';
        $params[] = $fecha;
    }

    $where = $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '';

    return obtenerFilas(
        $db,
        SQL_CITAS . $where . " ORDER BY c.fecha ASC, c.hora ASC",
        $tipos,
        $params
    );
}

function obtenerCita(mysqli $db, int $id): ?array {
    return obtenerFila($db, "SELECT id, fecha FROM citas WHERE id = ?", 'i', [$id]);
}

/** ¿El socio ya tiene una cita en esa fecha y hora? */
function socioTieneCita(mysqli $db, int $socio, string $fecha, string $hora): bool {
    $fila = obtenerFila(
        $db,
        "SELECT COUNT(*) AS total FROM citas WHERE socio = ? AND fecha = ? AND hora = ?",
        'iss',
        [$socio, $fecha, $hora]
    );
    return (int) $fila['total'] > 0;
}

function insertarCita(mysqli $db, int $socio, int $servicio, string $fecha, string $hora): int {
    return ejecutarEscritura(
        $db,
        "INSERT INTO citas (socio, servicio, fecha, hora) VALUES (?, ?, ?, ?)",
        'iiss',
        [$socio, $servicio, $fecha, $hora]
    );
}

function borrarCita(mysqli $db, int $id): int {
    return ejecutarEscritura($db, "DELETE FROM citas WHERE id = ?", 'i', [$id]);
}