import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/"; // remover quando for para o servidor

let chart_tvoc = null;

async function atualizarGraficoTVOC(inicio, fim) {
    try {
        
        const res = await axios.get(base + "get_tvoc_aqi.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
       

        //const res = await axios.get(base + "get_tvoc_aqi.json"); // remover depois
        const data = res.data;

        if (!data.series || data.series.length === 0) {
            console.warn("Sem dados para o período.");
            return;
        }

        // ============================
        // PREPARAR DADOS PARA O GRÁFICO
        // ============================

        // Eixo Y (categorias)
        const categoriasAQI = data.series.map(item => "AQI " + item.aqi);
        console.log(categoriasAQI);

        // Eixo X (TVOC médio)
        const tvocValores = data.series.map(item => item.tvoc_medio);

        // Cores por nível AQI
        const coresAQI = [
            "#3CB043", // AQI 0 -> verde
            "#7CD420", // AQI 1 -> verde amarelado
            "#FFD600", // AQI 2 -> amarelo
            "#FF8F00", // AQI 3 -> laranja (cor padrão Mabel)
            "#FF5252", // AQI 4 -> vermelho claro
            "#D50000"  // AQI 5 -> vermelho escuro
        ];

        const cores = data.series.map(item => coresAQI[item.aqi] || "#888");

        // ============================
        // CONFIGURAÇÃO DO GRÁFICO
        // ============================

        const options = {
            chart: {
                type: "bar",
                height: 400,
                background: "transparent",
                toolbar: {
                    show: true,
                    tools: {
                        download: true,
                        zoom: false,
                        pan: false,
                        reset: false
                    }
                }
            },

            plotOptions: {
                bar: {
                    horizontal: true,
                    borderRadius: 5,
                    distributed: true  // cada barra sua própria cor
                }
            },

            series: [{
                name: "TVOC Médio (ppb)",
                data: tvocValores
            }],

            xaxis: {
                categories: categoriasAQI,
                title: { text: "TVOC Médio (ppb)" },
                labels: {
                    style: { fontSize: "12px" }
                }
            },


            yaxis: {
                type: "category",
                categories: categoriasAQI,
                labels: {
                    show: true,
                    style: { fontSize: "12px" }
                }
            },



            colors: cores,

            dataLabels: {
                enabled: true,
                formatter: val => val.toFixed(2) + " ppb"
            },

            tooltip: {
                y: {
                    formatter: val => val.toFixed(2) + " ppb"
                }
            },

            grid: {
                borderColor: "#eee",
                padding: { left: 10, right: 10 }
            }
        };

        // ============================
        // RENDERIZAÇÃO
        // ============================

        const el = document.querySelector("#grafico-tvoc-aqi");

        if (chart_tvoc) chart_tvoc.destroy();

        chart_tvoc = new ApexCharts(el, options);
        chart_tvoc.render();

    } catch (err) {
        console.error("Erro ao carregar gráfico TVOC:", err);
    }
}

/* ======================================================
   EVENTO GLOBAL vindo do main.js
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoTVOC(minData, maxData);
});

/* ======================================================
   BOTÃO DO FILTRO
====================================================== */
document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoTVOC(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});
