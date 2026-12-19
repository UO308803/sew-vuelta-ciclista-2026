"use strict";
class Ciudad {
    constructor (nombre, pais, gentilicio){
        this.nombre=nombre;
        this.pais=pais;
        this.gentilicio=gentilicio;
    }
    nombre;
    pais;
    gentilicio;
    poblacion;
    coordenadasCentro;
    rellenarAtributos(){
        this.poblacion = 680;
        this.coordenadasCentro = "37.18, -3.06, 1182";
    }
    getCiudad(){
        return this.nombre;
    }
    getPais(){
        return this.pais;
    }
    getInformacionSecundaria(){
        const list = document.createElement("ul");
        const g = document.createElement("li");
        g.textContent = this.gentilicio;
        const p = document.createElement("li");
        p.textContent = this.poblacion;
        list.appendChild(g);
        list.appendChild(p);
        return list;
    }
    escribeCoordenadas(){
        const p = document.createElement("p");
        p.textContent = this.coordenadasCentro; //IDK if any more info is needed
        document.querySelector("body main > section").appendChild(p);
    }
    getMeteorologia(){
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather?lat=37.18&lon=-3.06&appid=093245eb2c743e9d3ad80a29b3804fd6&mode=xml&units=metric",
            method: "GET",
            success: (datos) => {
                this.procesarXml(datos);
            },
            error: function() {
                console.error("No se han podido obtener los datos meteorológicos");
            }
        })
    }
    procesarXml(datos){
        
        let temp = $(datos).find("temperature").attr("value");
        let feelslike = $(datos).find("feels_like").attr("value");
        let humid = $(datos).find("humidity").attr("value");
        let press = $(datos).find("pressure").attr("value");
        let speed = $(datos).find("wind speed").attr("value");
        let direct = $(datos).find("wind direction").attr("name");
        let sunrise = $(datos).find("city sun").attr("rise");
        let sunset = $(datos).find("city sun").attr("set");
        let icono = $(datos).find("weather").attr("icon");
        let desc = $(datos).find("weather").attr("value");

        let h = document.createElement("h3");
        let date = new Date();
        h.textContent = "El tiempo meteorológico hoy ("+date+")";

        let img = $("<img />")
            .attr("src", "https://openweathermap.org/img/wn/" + icono + "@2x.png")
            .attr("alt", desc);

        let list = $("<ul></ul>");

        list.append($("<li></li>").text("Temperatura actual: " + temp + " °C"));
        list.append($("<li></li>").text("Sensación térmica: " + feelslike + " °C"));
        list.append($("<li></li>").text("Humedad: " + humid + " %"));
        list.append($("<li></li>").text("Presión atmosférica: " + press + " hPa"));
        list.append($("<li></li>").text("Velocidad del viento: " + speed + " m/s"));
        list.append($("<li></li>").text("Dirección del viento: " + direct));
        list.append($("<li></li>").text("Salida del sol: " + sunrise));
        list.append($("<li></li>").text("Puesta del sol: " + sunset));

        let s = $("<section class='meteorologia'></section>");

        s.append(h);
        s.append(img);
        s.append(list);

        $("body main").append(s);

    }

}

let c = new Ciudad("La Calahorra", "España", "calahorrano");
c.rellenarAtributos();
const section = document.createElement("section");

const header = document.createElement("h3");
header.textContent = c.getCiudad() + ", " + c.getPais();
section.appendChild(header);
section.appendChild(c.getInformacionSecundaria());

document.querySelector("h2").insertAdjacentElement("afterend", section);

c.escribeCoordenadas();

c.getMeteorologia();