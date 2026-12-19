<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* TODO: Declaración de atributos de la clase */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct(){
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $db = null;
        $mensaje = "";
        try{
            $db = $this->conectarServidor();
            $sqlString = $this->leerScriptSQL("crearBD-LaVuelta2026.sql");
            
            if (!$db->multi_query($sqlString)) {
                throw new Exception("Error al ejecutar el script SQL: " . $db->error);
            }

            $mensaje = "Base de datos y tablas creadas correctamente.";
        } catch(Exception $e){
            $mensaje = "Error al crear la base de datos: " . $e->getMessage();
        } finally{
            if($db != null){
                $db->close();
            }
            echo "<p>Conexión cerrada</p>";
        }
        return $mensaje;
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $db = null;
        try{

            $db = $this->conectarServidor();
            $sqlString = $this->leerScriptSQL("borrarBD-LaVuelta2026.sql");
            $db->query($sqlString);
            return "Base de datos borrada exitosamente";
        }catch(Exception $e){
            return "Error: " . $e->getMessage();
        }finally{
            if($db !== null){
                $db->close();
            }
        }
        return "";
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $db = null;
        try{

            $db = $this->conectarServidor();
            $sqlString = $this->leerScriptSQL("reinicializarBD-LaVuelta2026.sql");
            $db->multi_query($sqlString);
            return "Base de datos reinicializada exitosamente";
        }catch(Exception $e){
            return "Error: " . $e->getMessage();
        }finally{
            if($db !== null){
                $db->close();
            }
        }
        return "";
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $db = null;
        $stmt = null;
        $handle = null;
        $insertadas = 0;

        try {
            // Obtener instrucciones, csv y preparar el statement
            $sqlInsert = $this->leerScriptSQL("insertarEtapa.sql");
            $handle = fopen(__DIR__ . "/etapas.csv", "r");
            $db = $this->conectarBaseDatos();
            $stmt = $db->prepare($sqlInsert);
            
            // La primera línea no es de datos, por eso se extrae antes
            $cabecera = fgetcsv($handle, 0, ";");

            while (($fila = fgetcsv($handle, null,";")) !== false) {
                $etapa = (int) $fila[0];
                $fecha = (string) $fila[1];
                $salida = (string) $fila[2];
                $llegada = (string) $fila[3];
                $kilometros = (float) $fila[4];

                $stmt->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);

                if (!$stmt->execute()) {
                    throw new Exception("Error al insertar la etapa {$etapa}: " . $stmt->error);
                }
                $insertadas++;
            }

            return "Se han insertado {$insertadas} etapas correctamente.";
        } catch (Exception $e) {
            return "Error al cargar el CSV: " . $e->getMessage();
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            if ($db instanceof mysqli) {
                $db->close();
            }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $db = null;
        $stmtEquipo = null;
        $stmtCorredor = null;
        $equiposInsertados = 1;
        $corredoresInsertados = 0;
        try{
            $archivo = __DIR__ . "/../js/lavuelta.json";
            $datos = file_get_contents($archivo);
            // Se convierte el JSON en un objeto PHP
            $json = json_decode($datos);
            if($json==null) {
                throw new Exception("Error en el archivo JSON recibido");
            }

            // Obtener las sentencias SQL desde scripts-SQL
            $sqlEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $sqlCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $db = $this->conectarBaseDatos();
            $stmtEquipo = $db->prepare($sqlEquipo);
            $stmtCorredor = $db->prepare($sqlCorredor);

            //Insertar equipo con sus corredores
            foreach($json->equipos as $equipo){
                $codigoUci = (string) $equipo->codigo_uci;
                $nombreEquipo = (string) $equipo->nombre;

                $stmtEquipo->bind_param("iss", $equiposInsertados, $codigoUci, $nombreEquipo);
                if (!$stmtEquipo->execute()) {
                    throw new Exception("Error al insertar el equipo " . $stmtEquipo->error);
                }

                foreach($equipo->corredores as $corredor){
                    $dorsal = (int) $corredor->dorsal;
                    $nombreCorredor = (string) $corredor->nombre;
                    $nacionalidad = (string) $corredor->nacionalidad;

                    $stmtCorredor->bind_param("issi",$dorsal,$nombreCorredor, $nacionalidad, $equiposInsertados);

                    if (!$stmtCorredor->execute()) {
                        throw new Exception(
                            "Error al insertar corredor {$dorsal}: " . $stmtCorredor->error
                        );
                    }

                    $corredoresInsertados++;
                }
                $equiposInsertados++;
            }
            $equiposN = $equiposInsertados - 1;
            return "JSON cargado correctamente: {$equiposN} equipos y {$corredoresInsertados} corredores insertados.";
            
        }catch(Exception $e){
            return "Error al cargar el JSON: " . $e->getMessage();
        }finally {
            if ($stmtEquipo) {
                $stmtEquipo->close();
            }
            if ($stmtCorredor) {
                $stmtCorredor->close();
            }
            if ($db) {
                $db->close();
            }
        }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $db = null;
        $stmt = null;
        $insertados = 0;

        try {
            $rutaXml = __DIR__ . "/abandonos.xml"; 
            if (!file_exists($rutaXml)) {
                throw new Exception("No se encuentra el archivo XML en '$rutaXml'.");
            }

            $contenidoXml = file_get_contents($rutaXml);
            if ($contenidoXml === false) {
                throw new Exception("No se pudo leer el archivo XML '$rutaXml'.");
            }

            //Convertir el contenido en un objeto SimpleXMLElement
            $xml = new SimpleXMLElement($contenidoXml);

            //Obtener el script SQL de inserción y conectar a la BD
            $sqlInsert = $this->leerScriptSQL("insertarAbandono.sql");
            $db = $this->conectarBaseDatos();
            $stmt = $db->prepare($sqlInsert);

            foreach ($xml->etapa as $etapa) {
                $etapaAbandono = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $stmt->bind_param("iis", $dorsal, $etapaAbandono, $motivo);
                    if (!$stmt->execute()) {
                        throw new Exception("Error al insertar el abandono del dorsal {$dorsal} en etapa {$etapaAbandono}");
                    }

                    $insertados++;
                }
            }

            return "Se han insertado {$insertados} abandonos correctamente desde el XML.";
        } catch (Exception $e) {
            return "Error al cargar el XML: " . $e->getMessage();
        } finally {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            if ($db instanceof mysqli) {
                $db->close();
            }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        $datos = [];

        if ($numEtapa === 21) {
            try {
                $fichero = fopen('etapa21.csv', 'r');

                if ($fichero === false) {
                    throw new Exception("No se pudo abrir el fichero etapa21.csv");
                }

                while (($fila = fgetcsv($fichero, 0, ';')) !== false) {
                    $datos[] = $fila;
                }

            } catch (Exception $e) {
                echo "Error al leer el CSV: " . $e->getMessage();

            } finally {
                if (is_resource($fichero)) {
                    fclose($fichero);
                }
            }

        return $datos;
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $urlComplete = $this->urlBaseEtapa . $numEtapa;
        $scraper = new ScraperVuelta($urlComplete);
        return $scraper->procesar();
        
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(0);
        $db = null;
        $stmtInsert = null;

        try {
            $db = $this->conectarBaseDatos();

            $sqlInsert = $this->leerScriptSQL("insertarClasificacionEtapa.sql");
            $stmtInsert = $db->prepare($sqlInsert);
            $totalInsertados = 0;

            // 3. Recorrer desde etapa 1 hasta $etapa
            for ($i = 1; $i <= $etapa; $i++) {
                $datosEtapa = $this->descargarDatosEtapa($i);

                foreach ($datosEtapa as $item) {
                    // Adapta según si $item es objeto (Corredor) o array
                    $dorsal = is_object($item) ? (int) $item->dorsal : (int) ($item['dorsal'] ?? 0);
                    $posicion = is_object($item) ? (int) ($item->puesto ?? $item->posicion ?? 0) : (int) ($item['posicion'] ?? 0);
                    $tiempoSeg = is_object($item)
                        ? $this->tiempoEnSegundos((string) ($item->tiempo ?? ''))
                        : $this->tiempoEnSegundos((string) ($item['tiempo'] ?? ''));
                    $bonifSeg = is_object($item)
                        ? $this->tiempoEnSegundos((string) ($item->bonificacion ?? ''))
                        : $this->tiempoEnSegundos((string) ($item['bonificacion'] ?? ''));
                    $penalSeg = is_object($item)
                        ? $this->tiempoEnSegundos((string) ($item->penalizacion ?? ''))
                        : $this->tiempoEnSegundos((string) ($item['penalizacion'] ?? ''));

                    $stmtInsert->bind_param("iiiiii", $i, $dorsal, $posicion, $tiempoSeg, $bonifSeg, $penalSeg);

                    if ($dorsal <= 0) {
                        continue;
                    }

                    try {
                        $stmtInsert->execute();
                    } catch (mysqli_sql_exception $e) {
                        throw new Exception("Fallo en Etapa {$i}, dorsal {$dorsal} (datos: " . json_encode($item) . ") -> " . $e->getMessage());
                    }

                    $totalInsertados++;
                }
            }

            return "Clasificaciones cargadas correctamente hasta la etapa {$etapa} ({$totalInsertados} registros).";
            } catch (Exception $e) {
                return "Error al obtener/guardar la clasificación: " . $e->getMessage();
            } finally {
                if ($stmtInsert instanceof mysqli_stmt) {
                    $stmtInsert->close();
                }
                if ($db instanceof mysqli) {
                    $db->close();
                }
                set_time_limit(30);
            }
    }
    
    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = $this->conectarBaseDatos();
        $etapaActual = 13;
        return [
            'etapaActual' => 13,
            'infoEtapa'   => $this->obtenerInfoEtapa($conexion,$etapaActual),
            'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion,$etapaActual),
            'general'     => $this->obtenerClasificacionGeneral($conexion,$etapaActual),
            'equipos'     => $this->obtenerClasificacionEquipos($conexion,$etapaActual)
        ];
    }

    /* TODO: Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sql = $this->leerScriptSQL("consultarInfoEtapa.sql");
        try {
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($fila = $resultado->fetch_assoc()) {

                $fecha = date("d/m/Y", strtotime($fila['fecha']));

                $info = $fila['salida'] . " > " .
                        $fila['llegada'] . " - " .
                        $fecha;

                $stmt->close();
                return $info;
            }

            $stmt->close();
            return "";

        } catch (Exception $e) {
            return "Error al obtener la información de la etapa: " . $e->getMessage();
        }
    }

    /* TODO: Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $clasificacion = [];
        $sql = $this->leerScriptSQL("consultarClasificacionEtapa.sql");
        try {
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            while ($fila = $resultado->fetch_assoc()) {
                $corredor = [
                    'posicion'     => $fila['posicion'],
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo']
                ];
                $clasificacion[] = $corredor;
            }

            $stmt->close();
            return $clasificacion;

        } catch (Exception $e) {
            return "Error al obtener la información de la etapa: " . $e->getMessage();
        }
    }

    /* TODO: Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $clasificacion = [];
        $sql = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
        try {
            $stmt = $conexion->prepare($sql);

            $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $posicion = 1;

            while ($fila = $resultado->fetch_assoc()) {
                $corredor = [
                    'posicion'     => $posicion++,
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo_total']
                ];
                $clasificacion[] = $corredor;
            }

            $stmt->close();
            return $clasificacion;

        } catch (Exception $e) {
            return "Error al obtener la información de la etapa: " . $e->getMessage();
        }
    }

    /* TODO: Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
        $stmt = null;

        try {
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("i", $hastaEtapa);
            $stmt->execute();
            $resultado = $stmt->get_result();

            // 1. Agrupar tiempos por equipo y etapa
            $equiposEtapas = [];
            while ($fila = $resultado->fetch_assoc()) {
                $codigoUci = $fila['codigo_uci'];
                $nombreEquipo = $fila['equipo'];
                $etapa = (int) $fila['etapa'];
                $segundos = (int) $fila['tiempo_segundos'];

                if (!isset($equiposEtapas[$codigoUci])) {
                    $equiposEtapas[$codigoUci] = [
                        'codigo_uci' => $codigoUci,
                        'equipo'     => $nombreEquipo,
                        'etapas'     => []
                    ];
                }

                $equiposEtapas[$codigoUci]['etapas'][$etapa][] = $segundos;
            }

            // 2. Para cada equipo y etapa, ordenar tiempos y sumar los 3 mejores
            $totalesEquipos = [];
            foreach ($equiposEtapas as $codigoUci => $datosEquipo) {
                $totalSegundos = 0;

                foreach ($datosEquipo['etapas'] as $tiemposEtapa) {
                    sort($tiemposEtapa, SORT_NUMERIC);
                    $tresMejores = array_slice($tiemposEtapa, 0, 3);
                    $totalSegundos += array_sum($tresMejores);
                }

                $totalesEquipos[] = [
                    'codigo_uci'     => $datosEquipo['codigo_uci'],
                    'equipo'         => $datosEquipo['equipo'],
                    'total_segundos' => $totalSegundos
                ];
            }

            // 3. Ordenar los equipos de menor a mayor tiempo total
            usort($totalesEquipos, function (array $a, array $b): int {
                return $a['total_segundos'] <=> $b['total_segundos'];
            });

            // 4. Formatear salida con: posicion, codigo_uci, equipo y tiempo
            $clasificacion = [];
            $posicion = 1;
            foreach ($totalesEquipos as $eq) {
                $horas = intdiv($eq['total_segundos'], 3600);
                $minutos = intdiv($eq['total_segundos'] % 3600, 60);
                $segundos = $eq['total_segundos'] % 60;
                $tiempoFormateado = sprintf("%02d:%02d:%02d", $horas, $minutos, $segundos);

                $clasificacion[] = [
                    'posicion'   => $posicion++,
                    'codigo_uci' => $eq['codigo_uci'],
                    'equipo'     => $eq['equipo'],
                    'tiempo'     => $tiempoFormateado
                ];
            }

            return $clasificacion;
        } catch (Exception $e) {
            return [];
        } finally {
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
