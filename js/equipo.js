"use strict";
class Ciclista {
    constructor(dorsal, nacionalidad, nacionalidad_codigo, nombre, apellidos, fecha_nacimiento){
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidad_codigo = nacionalidad_codigo;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fecha_nacimiento = fecha_nacimiento;
    }
    dorsal;
    nacionalidad;
    nacionalidad_codigo;
    nombre;
    apellidos;
    fecha_nacimiento;
    getNombreCompleto(){
        return this.nombre + " – " + this.apellidos;
    }
    getDorsal(){
        return this.dorsal;
    }
    getInformacionAdicional(){
        return this.fecha_nacimiento + ", " + this.nacionalidad;
    }
}
class Equipo {
    constructor(nombre, codigo, pais){
        this.nombreEquipo = nombre;
        this.codigoEquipo = codigo;
        this.paisRepresentado = pais;
        this.alineacion = new Array();
    }
    nombreEquipo;
    codigoEquipo; //NCI
    paisRepresentado;
    nombreDirector;
    categoria;
    urlEquipo;
    alineacion;
    rellenarAtributos(){
        this.nombreDirector = "Imanol Erviti"
        this.categoria = "UCI WorldTeam";
        this.urlEquipo = "https://www.lavuelta.es/es/equipo/NCI/netcompany-ineos-cycling-team";
    }
    datosBasicos(){
        return this.nombreEquipo + " [" + this.codigoEquipo + "]";
    }
    getPais(){
        return this.paisRepresentado;
    }
    getInformacionSecundaria(){
        const list = document.createElement("ul");
        const d = document.createElement("li");
        d.textContent = this.nombreDirector;
        const c = document.createElement("li");
        c.textContent = this.categoria;
        list.appendChild(d);
        list.appendChild(c);
        return list;
    }
    getPaginaWeb(){
        const p = document.createElement("p");
        p.textContent = this.urlEquipo;
        document.querySelector("body main > section").appendChild(p);
    }
    async leerEquipo(){

        const respuesta = await fetch('js/lavuelta.json');
        if (!respuesta.ok){
            console.log('Error: ' + respuesta.status);
        }
        const datos = await respuesta.json();
        const datosEquipo = datos.equipos.find(element => element.codigo_uci == this.codigoEquipo);

        if(!datosEquipo){
            console.log('No existe el equipo ' + this.codigoEquipo);    
        }

        this.alinearCiclistas(datosEquipo);
    }
    alinearCiclistas(ciclistas){

        ciclistas.corredores.forEach(element => {

            this.alineacion.push(new Ciclista(
                element.dorsal, element.nacionalidad, element.nacionalidad_codigo, element.nombre, element.apellidos, element.fecha_nacimiento
            ));

        });

        this.alineacion.sort((a,b) => a.dorsal - b.dorsal);

    }
    mostrarAlineacion(){

        const s = document.createElement("section");
        const h3 = document.createElement("h3");
        h3.textContent = 'Alineación de los corredores';
        s.appendChild(h3);

        this.alineacion.forEach(ciclista => {
            const article = document.createElement("article")
            const h4 = document.createElement("h4");
            h4.textContent = ciclista.getNombreCompleto();
            article.appendChild(h4);
            const img = document.createElement("img");
            img.src = 'multimedia/ciclista.png';
            img.alt = 'Icono de ciclista';
            img.width = 128;
            img.height = 128;
            article.appendChild(img);
            const p1 = document.createElement("p");
            p1.textContent = ciclista.getDorsal();
            article.appendChild(p1);
            const p2 = document.createElement("p");
            p2.textContent = ciclista.getInformacionAdicional();
            article.appendChild(p2);  
            s.appendChild(article);         

        });

        document.querySelector("section").insertAdjacentElement("afterend", s);
    }

}

let e = new Equipo("NETCOMPANY INEOS CYCLING TEAM", "IGD", "Reino Unido");
e.rellenarAtributos();
const section = document.createElement("section");

const header = document.createElement("h3");
header.textContent = e.datosBasicos() + " - " + e.getPais();
section.appendChild(header);
section.appendChild(e.getInformacionSecundaria());

document.querySelector("h2").insertAdjacentElement("afterend", section);

e.getPaginaWeb();

(async function() {
    await e.leerEquipo();
    e.mostrarAlineacion();
})();





