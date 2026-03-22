import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/"; // remover depois e voltar o servidor
let chart_top5_co2 = null;

async function atualizarGraficoTop5CO2(dataInicio) {
    try {
        
        const res = await axios.get(base + "get_co2_top5.php", {
            params: { dataInicio: dataInicio }
        });
       

        //const res = await axios.get(base + "get_co2_top5.json"); // JSON fake
        const dados = res.data.series;

        if (!dados || dados.length === 0) {
            console.warn("Nenhum dado encontrado para Top 5 CO2.");
            return;
        }

        // Ordena por valor desc só para garantir
        dados.sort((a, b) => b.media_eco2 - a.media_eco2);

        // Datas formatadas
        const datas = dados.map(item => item.dataleitura);

        const datasFormatadas = datas.map(d => {
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}`;
        });

        // Valores
        const medias = dados.map(item => item.media_eco2);

        // Gráfico
        const options = {
            chart: {
                type: "bar",
                height: 400,
                background: "transparent",
                toolbar: {
                    show: true,
                    tools: {
                        download: false,
                        zoom: false,
                        pan: false,
                        selection: false,
                        zoomin: false,
                        zoomout: false,
                        reset: false
                    }
                }
            },

            series: [
                {
                    name: "Média de CO₂",
                    data: medias
                }
            ],

            colors: ["#E53935"], // vermelho elegante

            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: "60%"
                }
            },

            dataLabels: {
                enabled: true,
                formatter: val => val.toFixed(2),
                style: {
                    fontSize: "12px",
                    fontWeight: "bold",
                    colors: ["#333"]
                }
            },

            xaxis: {
                categories: datasFormatadas,
                labels: {
                    rotate: -45,
                    rotateAlways: true,
                    style: { fontSize: "11px" }
                }
            },

            yaxis: {
                title: { text: "ppm" },
                labels: {
                    formatter: val => val.toFixed(0)
                }
            },

            tooltip: {
                x: {
                    formatter: (_, opts) => datas[opts.dataPointIndex]
                },
                y: {
                    formatter: val => `${val.toFixed(2)} ppm`
                }
            },

            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            },

            legend: {
                show: false
            }
        };

        const el = document.querySelector("#grafico-top5-co2");

        if (chart_top5_co2) {
            chart_top5_co2.destroy();
            chart_top5_co2 = null;
        }

        chart_top5_co2 = new ApexCharts(el, options);
        chart_top5_co2.render();

    } catch (err) {
        console.error("Erro ao gerar gráfico de Top 5 CO2:", err);
    }
}

// Evento global vindo do main.js
document.addEventListener("datasCarregadas", e => {
    const { minData } = e.detail;
    atualizarGraficoTop5CO2(minData);
});

// Botão manual
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    atualizarGraficoTop5CO2(inicio);
});
