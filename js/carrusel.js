"use strict";
class Carrusel {
    constructor(busqueda){
        this.maximo = 5; //En un lado pone 4 y en otro 5...?
        this.actual = 0;
        this.busqueda = busqueda;

        this.actual = 0;
    }
    busqueda;
    actual;
    maximo;
    fotografias;
    getFotografias(){
        var flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
        return $.getJSON(flickrAPI, 
        {
            tags: this.busqueda,
            tagmode: "any",
            format: "json",
        });
    }
    procesarJSONFotografias(recogidas){
        this.fotografias = [];
        for (let i = 0; i < this.maximo; i++) {
            this.fotografias.push({
                url: recogidas.items[i].media.m.replace("_m.", "_z."),
                alt: recogidas.items[i].title
            });
        }
    }
    mostrarFotografias(){
        const a = document.createElement("article");
        const h2 = document.createElement("h2");
        h2.textContent = "Instantáneas de LaVuelta";
        a.appendChild(h2);
        const img = document.createElement("img");
        img.src = this.fotografias[this.actual].url;
        img.alt = this.fotografias[this.actual].alt;
        a.appendChild(img);
        document.querySelector("main").appendChild(a);
        setInterval(this.cambiarFotografia.bind(this), 5000);
    }
    cambiarFotografia() {
        this.actual++;
        if (this.actual >= this.maximo) {
            this.actual = 0;
        }
        const img = document.querySelector("article img");
        img.src = this.fotografias[this.actual].url;
        img.alt = this.fotografias[this.actual].alt;
    }
}

const c = new Carrusel("lavuelta2026");
c.getFotografias().then((r) => {
    c.procesarJSONFotografias(r);
    c.mostrarFotografias();
});