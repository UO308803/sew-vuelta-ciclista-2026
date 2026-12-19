"use strict"
class Noticias {
    constructor(busqueda, url){
        this.busqueda = busqueda;
        this.url = url;
    }
    busqueda;
    url;
    async buscar(){
        const ans = await fetch(this.url+
            "?api_token=JfaFUUtBhr3uExIcISkD8gBaydCZQZC3BEtzVa03&search="
            + this.busqueda+"&language=es"); 
        const json = await ans.json();
        if(!ans.ok){
            throw new Error("Error HTTP: "+ans.status);
        }
        return json;
    }
    async procesarInformacion(){
        const json = await this.buscar();
        let s = $("<section></section>");
        let h2 = $("<h2></h2>");
        h2.text("Noticias");
        s.append(h2);

        json.data.forEach(element => {
            let title = element.title;
            let snippet = element.snippet;
            let source = element.source;
            let url = element.url;
            let a = $("<article></article>");
            let h3 = $("<h3></h3>").text(title);
            let p = $("<p></p>").text(snippet);
            let src = $("<a></a>").attr("href", url).text(source);

            a.append(h3);
            a.append(p);
            a.append(src);
            s.append(a);
        });

        while ($("main article").length === 0) {
            await new Promise(resolve => setTimeout(resolve, 100));
        }

        $("main article").after(s);
    }
}

const n = new Noticias("'LaVuelta 2026'", "https://api.thenewsapi.com/v1/news/all");
n.procesarInformacion();