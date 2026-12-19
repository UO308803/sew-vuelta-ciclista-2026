class Formulario{
    constructor(){
        this.puntuacion = 0;
        var button = document.querySelector("button");
        button.addEventListener("click", (event) => {
            event.preventDefault();
            this.analizar(event);
        });
    }
    puntuacion;
    dureza;
    comentario;
    nombre;
    analizar(event){
        this.puntuacion = 0;
        const form = event.target.form;
        this.dureza = form.querySelector('[name="p6"]').value;
        this.comentario = form.querySelector('[name="p9"]').value;
        this.nombre = form.querySelector('[name="p10"]').value;
        if (form.querySelector('[name="p1"]').value == 20){
            this.puntuacion++;
        }
        if (form.querySelector('[name="p2"]').value == '2026-09-12'){
            this.puntuacion++;
        }
        if (form.querySelector('[name="p3"]').value == "La Calahorra"){
            this.puntuacion++;
        }
        if (form.querySelector('[name="p4"]:checked').value = "Montaña"){
            this.puntuacion++;
        }
        let checkboxes = form.querySelectorAll('[name="p5"]');
        if(checkboxes[0].checked && checkboxes[1].checked && !checkboxes[2].checked && !checkboxes[3].checked && !checkboxes[4].checked){
            this.puntuacion++;
        }
        if (form.querySelector('[name="p7"]').value == "186"){
            this.puntuacion++;
        }
        if (form.querySelector('[name="p8"]').value == "4890"){
            this.puntuacion++;
        }

        this.calificar();
    }
    calificar(){
        const p = document.createElement('p');
        p.textContent = this.nombre + " has obtenido " + this.puntuacion + " puntos, la dureza que le has asignado a la etapa es " + this.dureza + " y tu descripcion es " + this.comentario;
        document.querySelector("button").insertAdjacentElement('afterend', p);
    }
}

let form = new Formulario();

