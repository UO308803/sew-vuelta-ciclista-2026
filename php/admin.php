<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorClasificaciones.php
require_once 'controladorAdmin.php';
//Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>


    <meta name="author" content="Ferran Gordo Olaso">
    <meta name="description" content="Documento ciclista del proyecto LaVuelta2026"> 
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- COMPROBAR 
          ENLACES -->
    <link rel="icon" href="../multimedia/favicon.png">
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css">
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css">

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
    
    <h1><a href="../index.html" title="Página principal">LaVuelta2026</a></h1>
    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
    <nav>
        <a href="../index.html" title="Índice de la página web">Inicio</a>
        <a href="../ciclista.html" title="Información de los ciclistas que compiten en La Vuelta">Ciclista</a>
        <a href="../equipo.html" title="Información de los equipos que compiten en La Vuelta">Equipo</a>
        <a href="../etapa.html" title="Información sobre las distintas etapas de La Vuelta">Etapa</a>  
        <a href="../meteorologia.html" title="Datos meteorológicos pertinentes a La Vuelta">Meteorología</a>
        <a href="../clasificaciones.php" title="Clasificaciones de los distintos competidores">Clasificaciones</a>
        <a href="../juegos.html" title="Juegos temáticos ?">Juegos</a>
        <a href="../ayuda.html" title="Asistencia para la navegación y uso de la página">Ayuda</a>
    </nav>
    
</header>

<!--Herramientas-->
<div>
    <search>
        <label for="busqueda"><img src="../multimedia/buscador.png" alt="Imagen lupa"></label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar...">
    </search>
    <a href="php/admin.php" title="Admin" aria-current="page"><img src="../multimedia/admin.png" alt="icono admin" width="16"
            height="16">Admin</a>
</div>


<nav aria-label="migas">
    <ol>
        <li><a href="../index.html" title="Índice de la página web">Inicio</a></li>
        <li> / </li>
        <li><a href="admin.php" title="Menú de administrador" aria-current="page">Admin</a></li>
    </ol>
</nav>

<main>
<?= $contenidoMain ?>
</main>


<footer>
    <p>Ferran Gordo Olaso</p>
    <address>
        <a href="mailto:UO308803@uniovi.es">UO308803@uniovi.es</a>
    </address>
</footer>

</body>
</html>