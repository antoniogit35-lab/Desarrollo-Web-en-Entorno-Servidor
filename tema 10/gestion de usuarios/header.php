<header>
    <div class="header-content">
        <?php
        if (session_status() === PHP_SESSION_NONE) session_start();
        require_once "utilidades.php";
        $pagina_actual = basename($_SERVER['PHP_SELF']);
        $privilegios = true;
        echo "<div><h1>Bienvenido a Mi Página Web</h1>";

        if (!isset($_SESSION["nombre"]) && $pagina_actual != "index.php" && $pagina_actual != "usuarios.php") {
            echo "<h2>Tienes que tener cuenta para estar aquí</h2></div>";
            $privilegios = false;
        } else if (isset($_SESSION["nombre"]) && $pagina_actual == "servicios.php"
                   && !in_array($_SESSION["tipo"], ["admin", "socio"])) {
            echo "<h2>Tienes que ser socio o admin para estar aquí</h2></div>";
            $privilegios = false;
        } else {
            echo "</div>";
        }

        if (isset($_SESSION["error"])) {
            echo "<p style='color:red'>" . htmlspecialchars($_SESSION["error"]) . "</p>";
            unset($_SESSION["error"]);
        }

        if (isset($_SESSION["nombre"])) {
            echo formulario_sesion_iniciada($_SESSION["nombre"]);
        } else {
            echo formulario_para_iniciar_sesion($pagina_actual);
        }
        ?>
    </div>
</header>

<?php
echo menu_navegacion();
if (!$privilegios) { die(); }
?>