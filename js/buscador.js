"use strict";
class Buscador {
    constructor(){
        document.querySelector("search > input").addEventListener("keypress", (event) => {
            this.buscar();
        });
        document.querySelector("search > label > img").addEventListener("click", (event) => {
            this.buscar();
        });
    }

    buscar(){
        this.limpiar_busqueda();
        let content = document.querySelector("search > input").value;

        const regexp = new RegExp(content, "gi");
        const dom = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

        let matches = new Array();
        let node = dom.nextNode();
        while(node){
            if(regexp.test(node.textContent)){
                matches.push(node);
                console.log(node);
            }

            node = dom.nextNode();
        }

        matches.forEach((node) =>{
            const partes = node.textContent.split(new RegExp(`(${content})`, 'gi'));
            node.replaceWith(...partes.map((parte, indice) => {
            if (indice % 2 === 0) return document.createTextNode(parte);
            const marca = document.createElement('mark');
            marca.textContent = parte;
            return marca;
            }));
        } );

    }

    limpiar_busqueda(){
        let marked = document.querySelectorAll("mark");

        marked.forEach((node) => {
            node.replaceWith(
                document.createTextNode(node.textContent)
            );
        });

        document.body.normalize();
    }
}

const buscador = new Buscador();