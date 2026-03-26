import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
//const base = "../../JSON/"; // remover depois
let chart_resumo = null;

// Atualizar gráfico
async function atualizarGraficoResumo(inicio, fim) {
    try {

        const res = await axios.get(base + "get_media.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });


        //const res = await axios.get(base + "get_media.json"); // JSON fake
        const data = res.data;

        if (!data.medias) {
            console.warn("Nenhum dado retornado.");
            return;
        }

        const valores = [
            data.medias.temp_interna,
            data.medias.temp_externa,
            data.medias.umid_interna,
            data.medias.umid_externa,
            data.medias.dif_temp_media
        ];

        const labels = [
            "Temp. Interna (TI)",
            "Temp. Externa (TE)",
            "Umid. Interna (HI)",
            "Umid. Externa (HE)",
            "Diferença TE - TI"
        ];

        const options = {
            chart: {
                type: "donut",
                height: 350,
                background: "transparent",
                toolbar: {
                    show: false // Toolbar geralmente não é necessário em gráficos Donut/Pie
                }
            },
            series: valores,
            labels: labels,

            colors: [
                "#009F54",  // verde HOME
                "#FFC107",  // amarelo MABEL
                "#11A3CF",  // azul PTQA
                "#b76f03",  // amarelo escuro
                "#00663A"   // verde escuro
            ],
            plotOptions: {
                pie: {
                    startAngle: -90, // Início do gráfico em um ângulo customizado
                    endAngle: 270,   // Fim do gráfico
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: false,
                                label: 'MÉDIAS',
                                formatter: function (w) {
                                    // Soma dos 5 valores (TI, TE, HI, HE, Diferença)
                                    const total = w.globals.series.reduce((a, b) => a + b, 0);
                                    // Mostra a soma total do que está sendo representado
                                    return `Total: ${total.toFixed(2)}`;
                                }
                            }
                        }
                    }
                }
            },

            dataLabels: {
                enabled: false // Desabilita o valor na fatia (como no seu exemplo de donut)
            }, 
            fill: {
                type: 'gradient',
                opacity: 0.9
            },

            // 4. LEGEND: Usando o formatador para exibir Nome - Valor
            legend: {
                position: "bottom",
                fontSize: "13px",
                formatter: function (val, opts) {
                    const valor = opts.w.globals.series[opts.seriesIndex];
                    // Exibe: "Nome da Métrica - Valor"
                    return val + " - " + valor.toFixed(2);
                }
            },

            tooltip: {
                y: {
                    formatter: (val) => `${parseFloat(val).toFixed(2)}`
                }
            },
            stroke: {
                width: 0 //Largura de borda
            }
        };

        // destruir gráfico anterior
        const el = document.querySelector("#grafico-resumo");
        if (chart_resumo) {
            chart_resumo.destroy();
            chart_resumo = null;
        }

        chart_resumo = new ApexCharts(el, options);
        chart_resumo.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}

// evento global do main.js
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoResumo(minData, maxData);
});

// botão de filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoResumo(inicio, fim);
});
