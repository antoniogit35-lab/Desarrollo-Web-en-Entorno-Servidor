-- ============================================================
-- Proyecto: Club de Taekwondo Nonote
-- Asignatura: Desarrollo Web en Entorno Servidor
-- Descripción: Creación de la base de datos, tablas,
--              relaciones y datos de ejemplo.
-- Credenciales de Prueba
--      admin / admin
--      antonio / Nonote2026
-- ============================================================

DROP DATABASE IF EXISTS club_deportivo;

CREATE DATABASE club_deportivo
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE club_deportivo;

-- ============================================================
-- Tabla: socio
-- ============================================================
CREATE TABLE socio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    dni VARCHAR(9) NOT NULL DEFAULT '',
    edad INT NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL DEFAULT '',
    foto VARCHAR(255) NOT NULL,
    fecha_alta DATE NOT NULL DEFAULT (CURDATE())
);

-- ============================================================
-- Tabla: servicio
-- ============================================================
CREATE TABLE servicio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(255) NOT NULL,
    duracion INT NOT NULL,
    precio DECIMAL(6,2) NOT NULL
);

-- ============================================================
-- Tabla: testimonio
-- ============================================================
CREATE TABLE testimonio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    autor INT NOT NULL,
    contenido TEXT NOT NULL,
    fecha DATE NOT NULL,

    CONSTRAINT fk_testimonio_socio
    FOREIGN KEY (autor)
    REFERENCES socio(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- ============================================================
-- Tabla: noticia
-- ============================================================
CREATE TABLE noticia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    contenido TEXT NOT NULL,
    imagen VARCHAR(255) NOT NULL,
    fecha_publicacion DATE NOT NULL
);

-- ============================================================
-- Tabla: citas
-- ============================================================
CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    socio INT NOT NULL,
    servicio INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,

    CONSTRAINT fk_citas_socio
    FOREIGN KEY (socio)
    REFERENCES socio(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_citas_servicio
    FOREIGN KEY (servicio)
    REFERENCES servicio(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- ============================================================
-- Datos de ejemplo: socios
-- ============================================================
INSERT INTO socio
(nombre, dni, edad, usuario, password, telefono, email, foto)
VALUES
('Antonio García', '12345678A', 25, 'antonio', '$2y$10$jyprmqiXC3I4SB.7iknasOyij33VIEEfdRju1bFvCPy5uvypOWSe6', '600111222', 'antonio@nonote.es', 'img/socios/antonio.jpg'),
('Lucía Martín',   '23456789B', 31, 'lucia',   '$2y$10$jyprmqiXC3I4SB.7iknasOyij33VIEEfdRju1bFvCPy5uvypOWSe6', '600333444', 'lucia@nonote.es',   'img/socios/lucia.jpg'),
('Javier Ruiz',    '34567890C', 28, 'javier',  '$2y$10$jyprmqiXC3I4SB.7iknasOyij33VIEEfdRju1bFvCPy5uvypOWSe6', '600555666', 'javier@nonote.es',  'img/socios/javier.jpg'),
('Marta López',    '45678901D', 35, 'marta',   '$2y$10$jyprmqiXC3I4SB.7iknasOyij33VIEEfdRju1bFvCPy5uvypOWSe6', '600777888', 'marta@nonote.es',   'img/socios/marta.jpg');

-- ============================================================
-- Datos de ejemplo: servicios de taekwondo
-- ============================================================
INSERT INTO servicio
(descripcion, duracion, precio)
VALUES
('Clase infantil de taekwondo', 60, 25.00),
('Clase adulto de taekwondo', 60, 30.00),
('Entrenamiento de combate', 90, 20.00),
('Preparación para examen de cinturón', 60, 15.00),
('Clase de defensa personal', 60, 18.00),
('Arbitraje y competición', 90, 22.00);

-- ============================================================
-- Datos de ejemplo: testimonios
-- ============================================================
INSERT INTO testimonio
(autor, contenido, fecha)
VALUES
(1, 'Los entrenadores del Club de Taekwondo Nonote son muy atentos y las clases están muy bien organizadas.', '2026-11-10'),
(2, 'He mejorado mucho mi técnica y mi confianza desde que entreno aquí.', '2026-11-15'),
(3, 'Muy buen ambiente en las clases y excelente preparación para los exámenes de cinturón.', '2026-11-20'),
(4, 'Las clases de defensa personal me han parecido muy útiles y prácticas.', '2026-11-25');

-- ============================================================
-- Datos de ejemplo: noticias
-- ============================================================
INSERT INTO noticia
(titulo, contenido, imagen, fecha_publicacion)
VALUES
('Nuevo horario de clases', 'El Club de Taekwondo Nonote amplía su horario con nuevos grupos infantiles y adultos. Consulta la recepción para conocer los horarios disponibles.', 'img/noticias/horario.jpg', '2026-11-01'),
('Examen de cinturón', 'El próximo examen de cinturón se celebrará a final de mes. Los alumnos interesados deben confirmar su asistencia en recepción.', 'img/noticias/examen.jpg', '2026-11-05'),
('Campeonato regional', 'Varios alumnos del club participarán en el próximo campeonato regional de taekwondo. ¡Mucha suerte a todos!', 'img/noticias/campeonato.jpg', '2026-11-10'),
('Nueva clase de defensa personal', 'Cada sábado se impartirá una nueva clase de defensa personal abierta a socios del club.', 'img/noticias/defensa.jpg', '2026-11-15'),
('Mejoras en el dojang', 'Hemos renovado parte del equipamiento del dojang para mejorar la seguridad y comodidad durante los entrenamientos.', 'img/noticias/dojang.jpg', '2026-11-20'),
('Inscripciones abiertas', 'Ya están abiertas las inscripciones para nuevos alumnos. Ven a conocernos y prueba una clase de taekwondo.', 'img/noticias/inscripciones.jpg', '2026-11-25');

-- ============================================================
-- Datos de ejemplo: citas
-- ============================================================
INSERT INTO citas
(socio, servicio, fecha, hora)
VALUES
(1, 1, '2026-12-02', '10:00:00'),
(2, 2, '2026-12-03', '17:30:00'),
(3, 3, '2026-12-05', '18:00:00'),
(4, 4, '2026-12-08', '11:00:00'),
(1, 5, '2026-12-10', '19:00:00');


ALTER TABLE socio
  ADD COLUMN dni VARCHAR(9) NOT NULL DEFAULT '' AFTER nombre,
  ADD COLUMN email VARCHAR(100) NOT NULL DEFAULT '' AFTER telefono,
  ADD COLUMN fecha_alta DATE NOT NULL DEFAULT (CURDATE());