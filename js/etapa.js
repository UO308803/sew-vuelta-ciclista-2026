class Etapa {
    constructor(){
        var input = document.querySelector('input[type = "file"]');
        input.addEventListener("change", (event)=>{
                this.cargarArchivo(event.target.files[0]);
            });
    }
    xml;
    cargarArchivo(archivo){
        let reader = new FileReader();
        reader.addEventListener("load", (event) => {
            this.xml = event.target.result;
            this.procesarXml();
        });
        reader.readAsText(archivo);
    }
    procesarXml(){
        const parser = new DOMParser();
        const doc = parser.parseFromString(this.xml, 'application/xml');
        this.actualizarTitulo(doc);
        this.generarInformacionGeneral(doc);
        this.generarClasificaciones(doc);
        this.generarMultimedia(doc);
        this.generarAltimetria(doc);
        this.limpiarSelector();
    }
    actualizarTitulo(xml){
        const numero = $(xml).find("etapas > etapa > numero_etapa").text();
        const nombre = $(xml).find("etapas > etapa > nombre_etapa").text();
        const fecha = $(xml).find("etapas > etapa > fecha").text();
        $("main > h2").text("Etapa "+numero+": "+nombre +" ("+fecha+")");
    }
    generarInformacionGeneral(xml){
        const s = $("<section></section>");
        const h3 = $("<h3></h3>").text("Datos");
        s.append(h3);
        let list = $("<ul></ul>");
        list.append($("<li></li>").text("Longitud: " + $(xml).find("etapas > etapa > longitud_etapa").text()+" km"));
        list.append($("<li></li>").text("Desnivel: " + $(xml).find("etapas > etapa > desnivel").text()+" m"));
        list.append($("<li></li>").text("Coordenadas del inicio: " + $(xml).find("etapas > etapa > posicion_inicio > longitud").text()+", "+$(xml).find("etapas > etapa > posicion_inicio > latitud").text()));
        list.append($("<li></li>").text("Coordenadas del fin: " + $(xml).find("etapas > etapa > posicion_fin > longitud").text()+", "+$(xml).find("etapas > etapa > posicion_fin > latitud").text()));
        list.append($("<li></li>").text("Tiempo del primer corredor: " + $(xml).find("etapas > etapa > tiempo_recorrido_ganador").text()));
        s.append(list);
        const h4 = $("<h4></h4>").text("Referencias");
        s.append(h4);
        let list2 = $("<ul></ul>");
        $(xml).find("etapas > etapa > referencias > referencia").each(function() {
            const url = $(this).text().trim();
            const link = $("<a></a>")
                .attr("href", url)
                .attr("target", "_blank")
                .text(url);
            const elemento = $("<li></li>").append(link);
            list2.append(elemento);
        });
        s.append(list2);
        $("body main").append(s);
    }
    generarClasificaciones(xml){
        const s = $("<section></section>");
        const h3 = $("<h3></h3>").text("Clasificaciones");
        s.append(h3);
        const h41 = $("<h4></h4>").text("Etapa");
        s.append(h41);
        let l1 = $("<ol></ol>");
        let listClasificadosEtapa = $(xml).find("etapas > etapa > primeros_clasificados_etapa > ciclista");
        l1.append($("<li></li>").text(listClasificadosEtapa.eq(0).text()));
        l1.append($("<li></li>").text(listClasificadosEtapa.eq(1).text()));
        l1.append($("<li></li>").text(listClasificadosEtapa.eq(2).text()));
        s.append(l1);
        const h42 = $("<h4></h4>").text("General");
        s.append(h42);
        let l2 = $("<ol></ol>");
        let listClasificadosGeneral = $(xml).find("etapas > etapa > primeros_clasificados_general > ciclista");
        l2.append($("<li></li>").text(listClasificadosGeneral.eq(0).text()));
        l2.append($("<li></li>").text(listClasificadosGeneral.eq(1).text()));
        l2.append($("<li></li>").text(listClasificadosGeneral.eq(2).text()));
        s.append(l2);
        const h43 = $("<h4></h4>").text("Por equipos");
        s.append(h43);
        let l3 = $("<ol></ol>");
        let listClasificadosEquipos = $(xml).find("etapas > etapa > primeros_clasificados_equipos > equipo");
        l3.append($("<li></li>").text(listClasificadosEquipos.eq(0).attr("nombre")));
        l3.append($("<li></li>").text(listClasificadosEquipos.eq(1).attr("nombre")));
        l3.append($("<li></li>").text(listClasificadosEquipos.eq(2).attr("nombre")));   
        s.append(l3);
        $("body main").append(s);
    }
    generarMultimedia(xml){
        const s = $("<section></section>");
        const h3 = $("<h3></h3>").text("Multimedia");
        s.append(h3);
        const imgs = $(xml).find("etapas > etapa > fotografias_etapa > fotografia_etapa");
        imgs.each(function () {
            const path = $(this).text().trim();
            const img = $("<img>").attr("src", path).attr("alt", path);
            s.append(img);
        });
        const videos = $(xml).find("etapas > etapa > videos_etapa > video_etapa");
        videos.each(function () {
            const path = $(this).text().trim();
            const video = $("<video></video>").attr("src", path).attr("controls", true);
            s.append(video);
        });
        const audios = $(xml).find("etapas > etapa > sonidos_etapa > sonido_etapa");
        audios.each(function () {
            const path = $(this).text().trim();
            const audio = $("<audio></audio>").attr("src", path).attr("controls", true);
            s.append(audio);
        });
        $("body main").append(s);
    }
    generarAltimetria(xml){
        const s = $("<section></section>");
        const h3 = $("<h3></h3>").text("Altimetría");
        s.append(h3);

        const img = $("<img>").attr("src", "xml/altimetria.svg?v=2").attr("alt", "Gráfico de altimetría")
            .attr("width", "720")
            .attr("height", "360");
        s.append(img);
        $("body main").append(s);
    }
    limpiarSelector(){
        $("main > label").remove();
        $("main > input").remove();
    }
}

new Etapa();

class CargadorKML {
    constructor(){
        this.direccion = "xml/etapa.kml";
        var input = document.querySelector('input[type = "file"]');
        input.addEventListener("change", (event)=>{
                this.leerArchivoKML();
            });
    }
    direccion;
    xml;
    puntos_kml;
    salida;
    async leerArchivoKML(){
        const ans = await fetch(this.direccion);
        const text = await ans.text();
        this.xml = $.parseXML(text);
        this.procesarArchivoKML();
        this.insertarCapaKML();
    }
    procesarArchivoKML() {
        this.puntos_kml = [];
        const puntos = $(this.xml).find("Placemark").has("Point");
        puntos.each((index, elemento) => {
            const coords = $(elemento).find("Point coordinates").text().trim();
            const val = coords.split(",");
            const punto = {
                longitud: parseFloat(val[0]),
                latitud: parseFloat(val[1]),
                altitud: parseFloat(val[2])
            };
            this.puntos_kml.push(punto);
            if (index === 0) {
                this.salida = punto;
            }
        });
    }
    insertarCapaKML() {
        const s = $("<section></section>");
        const h3 = $("<h3></h3>").text("Mapa dinámico");
        const div = $("<div></div>").attr("id", "map");
        s.append(h3);
        s.append(div);
        $("body main").append(s);

        const mapa = L.map("map");
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(mapa);
        L.marker([this.salida.latitud, this.salida.longitud])
            .addTo(mapa);
        const coordenadas = this.puntos_kml.map(punto => [
            punto.latitud,
            punto.longitud
        ]);
        const recorrido = L.polyline(coordenadas, {
            color: "red",
            weight: 4
        }).addTo(mapa);
        mapa.fitBounds(recorrido.getBounds());
    }
}

new CargadorKML();