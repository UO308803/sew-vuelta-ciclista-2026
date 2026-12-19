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

    /*  Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        try {
            // Conexión al servidor
            $db = $this->conectarServidor();
            // Creación de la base de datos
            $cadenaSQL = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $result = "Base de datos creada con éxito";
            $db->multi_query($cadenaSQL);
        }
        catch (mysqli_sql_exception $e) {
            $result = "Error MySQL: "
                . htmlspecialchars($e->getMessage());
        }
        catch (Exception $e) {
            $result = "Error general: "
                . htmlspecialchars($e->getMessage());
        }
        finally {
            if ($db !== null) {
                $db->close();
            }
            return $result;
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        try{

            $db = $this->conectarServidor();
            $statement = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $db->query($statement);
            $result = "Base de datos borrada correctamente";
        }catch(Exception $e){
            $result = "Error: " . $e->getMessage();
        }finally{
            if($db !== null){
                $db->close();
            }
        }
        return $result;
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        try{

            $db = $this->conectarServidor();
            $statement = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $db->multi_query($statement);
            $result = "Base de datos reinicializada correctamente";
        }catch(Exception $e){
            $result = "Error: " . $e->getMessage();
        }finally{
            if($db !== null){
                $db->close();
            }
        }
        return $result;
    }
    
    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        try {
            $db = $this->conectarBaseDatos();
            $stream = fopen(__DIR__ . "/etapas.csv", "r");
            $statement = $this->leerScriptSQL("insertarEtapa.sql");
            $ps = $db->prepare($statement);

            $first = fgetcsv($stream, 0, ";");
            while (($line = fgetcsv($stream, 0,";")) !== false) {
                $num = (int) $line[0];
                $fecha = (string) $line[1];
                $salida = (string) $line[2];
                $llegada = (string) $line[3];
                $kilometros = (float) $line[4];

                $ps->bind_param("isssd", $num, $fecha, $salida, $llegada, $kilometros);
                $psOutput = $ps->execute();
                if (!$psOutput) {
                    throw new Exception("Error al insertar la etapa " . $num . ": " . $ps->error);
                }
                
            }
            $result = "Etapas creadas con éxito";

        }
        catch (Exception $e) {
            $result = "Error general al cargar CSV: "
                . htmlspecialchars($e->getMessage());
        }
        finally {
            if ($db instanceof mysqli) {
                $db->close();
            }
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
            return $result;
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        try {
            $db = $this->conectarBaseDatos();
            $statementEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $statementCorredor = $this->leerScriptSQL("insertarCorredor.sql");
            $psEquipo = $db->prepare($statementEquipo);
            $psCorredor = $db->prepare($statementCorredor);
            $data = file_get_contents(__DIR__ . "/../js/lavuelta.json");
            $json = json_decode($data);
            if ($json == null ){
                throw new Exception("Error en el archivo lavuelta.json");
            }
            $idEquipo = 0;
            foreach($json->equipos as $equipo){
                $codigoUCI = (string) $equipo->codigo_uci;
                $nombreEquipo = (string) $equipo->nombre;
                $idEquipo++;
                $psEquipo->bind_param("iss", $idEquipo, $codigoUCI, $nombreEquipo);
                if(!$psEquipo->execute()){
                    throw new Exception("Error al cargar el equipo " . $nombreEquipo . ": " . $psEquipo->error);
                }

                foreach($equipo->corredores as $corredor){
                    $dorsal = (int) $corredor->dorsal;
                    $nombreCorredor = (string) $corredor->nombre;
                    $apellidoCorredor = (string) $corredor->apellidos;
                    $nombreCompleto = $nombreCorredor . " " . $apellidoCorredor;
                    $nacionalidad = (string) $corredor->nacionalidad_codigo;
                    $psCorredor->bind_param("issi",$dorsal, $nombreCompleto, $nacionalidad, $idEquipo);
                    if (!$psCorredor->execute()) {
                        throw new Exception( "Error al insertar corredor " . $dorsal . ": " . $psCorredor->error);
                    }
                }

            }

            
            $result = "Datos de equipos y corredores cargados con éxito";

        }
        catch (Exception $e) {
            $result = "Error al cargar JSON: "
                . htmlspecialchars($e->getMessage());
        }
        finally {
            if ($db instanceof mysqli) {
                $db->close();
            }
            if ($psEquipo instanceof mysqli_stmt) {
                $psEquipo->close();
            }
            if ($psCorredor instanceof mysqli_stmt) {
                $psCorredor->close();
            }
            return $result;
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        try {
            $db = $this->conectarBaseDatos();
            $statement = $this->leerScriptSQL("insertarAbandono.sql");
            $ps = $db->prepare($statement);
            $path = __DIR__ . "/abandonos.xml";
            if(!file_exists($path)){
                throw new Exception("No existe ningún archivo abandonos.xml en " . __DIR__);
            }
            $fileContent = file_get_contents($path);
            if(!$fileContent){
                throw new Exception("No se ha podido leer el archivo " . $path);
            }
            $xml = new SimpleXMLElement($fileContent);

            foreach($xml->etapa as $etapa){
                $etapaAbandono = (int) $etapa["numero"];
                foreach($etapa->abandono as $abandono){
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);
                    $ps->bind_param("iis", $dorsal, $etapaAbandono, $motivo);
                    if(!$ps->execute()){
                        throw new Exception("Error al insertar el abandono de dorsal " . $dorsal);
                    }
                }
            }
            
            $result = "Abandonos creados con éxito";

        }
        catch (Exception $e) {
            $result = "Error general al cargar CSV: "
                . htmlspecialchars($e->getMessage());
        }
        finally {
            if ($db instanceof mysqli) {
                $db->close();
            }
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
            return $result;
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        
        if ($numEtapa === 21) {
            try {
                $datos = [];
                $stream = fopen("etapa21.csv", "r");

                if (!$stream) {
                    throw new Exception("No se ha podido leer el archivo etapa21.csv");
                }
                $firstRow = fgetcsv($stream, 0, ';');
                while (($row = fgetcsv($stream, 0, ';')) !== false) {
                    $datos[] = $row;
                }

            } catch (Exception $e) {
                echo "Error de lectura en el CSV: " . $e->getMessage(); //Aquí no se devuelven strings...

            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } else {
            $url = $this->urlBaseEtapa . $numEtapa;
            $scraper = new ScraperVuelta($url);
            $datos = $scraper->procesar();
        }
        
        return $datos;
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(0);

        try {

            $db = $this->conectarBaseDatos();
            $clearStatement = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $db->query($clearStatement);
            $statement = $this->leerScriptSQL("insertarClasificacionEtapa.sql");
            $ps = $db->prepare($statement);

            for ($i = 1; $i<=$etapa; $i++){
                $datosEtapa = $this->descargarDatosEtapa($i);
                foreach($datosEtapa as $item){ //No suelo usar los operadores ternarios pero me lo enseño un amigo y para esto queda MUCHO más compacto
                    $dorsal = is_object($item) ? (int) $item->dorsal : (int) ($item['dorsal']);
                    $puesto = is_object($item) ? (int) ($item->puesto ?? $item->posicion) : (int) ($item['posicion']);
                    $tiempo = is_object($item) ? $this->tiempoEnSegundos((string) ($item->tiempo))
                        : $this->tiempoEnSegundos((string) ($item['tiempo']));
                    $bonificacion = is_object($item) ? $this->tiempoEnSegundos((string) ($item->bonificacion))
                        : $this->tiempoEnSegundos((string) ($item['bonificacion']));
                    $penalizacion = is_object($item) ? $this->tiempoEnSegundos((string) ($item->penalizacion))
                        : $this->tiempoEnSegundos((string) ($item['penalizacion']));

                    if ($dorsal <= 0){ //Si es inválido
                        continue;
                    }
                    $ps->bind_param("iiiiii", $i, $dorsal, $puesto, $tiempo, $bonificacion, $penalizacion);

                    if(!$ps->execute()){
                        $result = "Error al insertar el abandono de dorsal " . $dorsal;
                    }
                }
            }

            $result = "Clasificaciones creadas con éxito";
        } catch (Exception $e) {
                $result = "Error al obtener la clasificación: " . $e->getMessage();
        } finally {
            set_time_limit(30);
            if ($db instanceof mysqli) {
                $db->close();
            }
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
        }
        return $result;
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $array = [];
        try {
            $conexion = $this->conectarBaseDatos();
            $etapaActual = 20;
            $array = [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion,$etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion,$etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion,$etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion,$etapaActual)
            ];
        } catch (Exception $e){
            $result = "Algo ha salido mal al obtener los datos de la clasificación. " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
        
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        try {
            $statement = $this->leerScriptSQL("consultarInfoEtapa.sql");
            $ps = $conexion->prepare($statement);
            $ps->bind_param("i", $etapa);
            $ps->execute();
            $query = $ps->get_result();
            $row = $query->fetch_assoc();
            if ($row){
                $fecha = date("d/m/Y", strtotime($row['fecha']));
                $salida = $row['salida'];
                $llegada = $row['llegada'];
                $result = $salida . " > " . $llegada . " - " . $fecha;

            }
        }
        catch  (Exception $e) {
                $result = "Error al obtener la información de etapa: " . $e->getMessage();
        } finally {
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
        }
        return $result;
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $array = [];
        try {

            $statement = $this->leerScriptSQL("consultarClasificacionEtapa.sql");
            $ps = $conexion->prepare($statement);
            $ps->bind_param("i", $etapa);
            $ps->execute();
            $result = $ps->get_result();

            while ($row = $result->fetch_assoc()) {
                $corredor = ['posicion' => $row['posicion'],
                    'dorsal' => $row['dorsal'],
                    'ciclista' => $row['ciclista'],
                    'nacionalidad' => $row['nacionalidad'],
                    'equipo' => $row['equipo'],
                    'tiempo' => $row['tiempo']];

                $array[] = $corredor;
            }
        } catch (Exception $e) {
            echo "Error al obtener la clasificación individual de la etapa " . $etapa . ": " . $e->getMessage();
        } finally {
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
        }
        return $array;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $array = [];
        try {

            $statement = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
            $ps = $conexion->prepare($statement);
            $ps->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $ps->execute();
            $result = $ps->get_result();

            $posicion = 1;
            while ($row = $result->fetch_assoc()) {
                $corredor = ['posicion' => $posicion++,
                    'dorsal' => $row['dorsal'],
                    'ciclista' => $row['ciclista'],
                    'nacionalidad' => $row['nacionalidad'],
                    'equipo' => $row['equipo'],
                    'tiempo' => $row['tiempo_total']];

                $array[] = $corredor;
            }
        } catch (Exception $e) {
            echo "Error al obtener la clasificación general de la etapa " . $etapa . ": " . $e->getMessage();
        } finally {
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
        }
        return $array;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $array = [];

        try {
            $statement = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
            $ps = $conexion->prepare($statement);
            $ps->bind_param("i", $hastaEtapa);
            $ps->execute();
            $result = $ps->get_result();

            $equipos = [];
            while ($row = $result->fetch_assoc()) {
                $codigoUci = $row['codigo_uci'];
                $nombreEquipo = $row['equipo'];
                $etapa = (int) $row['etapa'];
                $segundos = (int) $row['tiempo_segundos'];

                if (!isset($equipos[$codigoUci])) {
                    $equipos[$codigoUci] = [
                        'codigo_uci' => $codigoUci,
                        'equipo'     => $nombreEquipo,
                        'etapas'     => []
                    ];
                }

                $equipos[$codigoUci][] = $segundos;
            }

            $totalesEquipos = [];
            foreach ($equipos as $codigoUci => $datosEquipo) {
                $totalSegundos = 0;

                foreach ($datosEquipo['etapas'] as $tiemposEtapa) {
                    sort($tiemposEtapa, SORT_NUMERIC);
                    $top = array_slice($tiemposEtapa, 0, 3);
                    $totalSegundos += array_sum($top);
                }

                $totalesEquipos[] = [
                    'codigo_uci'     => $datosEquipo['codigo_uci'],
                    'equipo'         => $datosEquipo['equipo'],
                    'total_segundos' => $totalSegundos
                ];
            }
            usort($totalesEquipos, 
                function (array $t1, array $t2): int {
                    return $t1['total_segundos'] - $t2['total_segundos'];
                }
            );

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

            
        } catch (Exception $e) {
            echo "Error al obtener la clasificación por equipos de la etapa " . $etapa . ": " . $e->getMessage();
        } finally {
            if ($ps instanceof mysqli_stmt) {
                $ps->close();
            }
        }
        return $array;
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
