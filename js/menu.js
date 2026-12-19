"use strict";
class Menu {
    constructor(boton, menu){
        this.boton = boton;
        this.menu = menu;
        boton.addEventListener("click", (event) => {
            this.desplegar();
        });
    }
    boton;
    menu;
    desplegar(){
        this.menu.classList.toggle("abierto");

        if (this.menu.classList.contains("abierto")){
            this.boton.textContent = "x";
            this.boton.setAttribute("aria-expanded", "true");
        } else {
            this.boton.textContent = "☰";
            this.boton.setAttribute("aria-expanded", "false");
        }
    }
}

const menu = new Menu(document.querySelector("header button"), document.querySelector("header nav"));