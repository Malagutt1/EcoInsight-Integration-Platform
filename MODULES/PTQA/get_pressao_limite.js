import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/";
let chart_alerta_pressao = null;

// Atualizar gráfico
async function atualizarGraficoAlertaPressao(inicio, fim) {
    try {
        
        const res = await axios.get(base + "get_pressao_limite.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
       

        //const res = await axios.get(base + "get_pressao_limite.json");
        let dados = res.data.series;

        if (!dados || dados.length === 0) {
            console.warn("Nenhum registro de pressão < 1000 hPa no período.");
            return;
        }

        // FILTRAR PELO PERÍODO
        dados = dados.filter(item => {
            const dataItem = new Date(item.dataleitura);
            const dInicio = new Date(inicio);
            const dFim = new Date(fim);

            return dataItem >= dInicio && dataItem <= dFim;
        });

        if (dados.length === 0) {
            console.warn("Sem registros neste período.");
            return;
        }

        // AGRUPAR POR DATA → pegar a MENOR pressão do dia
        const agrupado = {};

        dados.forEach(item => {
            const d = item.dataleitura;

            if (!agrupado[d]) {
                agrupado[d] = item.pressao;
            } else {
                if (item.pressao < agrupado[d]) {
                    agrupado[d] = item.pressao;
                }
            }
        });

        // LISTA DE DATAS ORDENADAS
        let datas = Object.keys(agrupado).sort();

        // 🔥 REMOVE DATAS COM VALORES NULOS, 0 OU INVALIDOS
        datas = datas.filter(d => {
            const v = agrupado[d];
            return v !== null && v !== undefined && v !== 0 && !isNaN(v);
        });

        // 🔥 CATEGORIAS E VALORES (já sem buracos)
        const categorias = datas.map(d => {
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}`;
        });

        const valores = datas.map(d => agrupado[d]);


        // CONFIG DO GRÁFICO
        const options = {
            chart: {
                type: "area",
                height: 400,
                background: "transparent",
                toolbar: {
                    show: true,
                    tools: {
                        download: false,
                        selection: false,
                        zoomin: true,
                        zoomout: true,
                        pan: false,
                        reset: true,
                        zoom: false
                    }
                }
            },

            series: [{
                name: "Pressão (<1000 hPa)",
                data: valores // usa os valores filtrados por dia
            }],

            xaxis: {
                categories: categorias, // datas formatadas (dd/mm)
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    rotateAlways: true,
                    style: { fontSize: "11px" }
                }
            },

            dataLabels: {
                enabled: false
            },

            tooltip: {
                x: { formatter: (_, opts) => categorias[opts.dataPointIndex] },
                y: { formatter: (val) => `${val.toFixed(2)} hPa` },
            },

            stroke: {
                curve: "smooth",
                width: 3
            },

            colors: ["#0066CC"], // azul do gráfico de pressão

            markers: {
                size: 3,
                colors: ["#003d88"],  // marcador mais escuro
                strokeColors: "#fff",
                strokeWidth: 1,
            },

            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 },
            },
        };

        const el = document.querySelector("#grafico-pressao");

        if (chart_alerta_pressao) {
            chart_alerta_pressao.destroy();
        }

        chart_alerta_pressao = new ApexCharts(el, options);
        chart_alerta_pressao.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico de pressão:", err);
    }
}

// ===============================
// EVENTOS
// ===============================
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoAlertaPressao(minData, maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoAlertaPressao(inicio, fim);
});
