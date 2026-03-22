import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/";
let chart_alerta_co2 = null;

// ===============================
// UTIL → calcular diferença entre duas datas
// ===============================
function calcularDiferencaEmDias(dataInicio, dataFim) {
    const inicio = new Date(dataInicio);
    const fim = new Date(dataFim);
    const diff = Math.abs(fim - inicio);
    return Math.ceil(diff / (1000 * 60 * 60 * 24));
}

// ===============================
// UTIL → downsample (mantém 1 data a cada X dias)
// ===============================
function downsampleDatas(lista, intervaloDias) {
    const resultado = [];
    let ultima = null;

    lista.forEach(str => {
        const atual = new Date(str);

        if (!ultima) {
            resultado.push(str);
            ultima = atual;
        } else {
            const diff = Math.floor((atual - ultima) / (1000 * 3600 * 24));
            if (diff >= intervaloDias) {
                resultado.push(str);
                ultima = atual;
            }
        }
    });

    return resultado;
}

async function atualizarGraficoAlertaCO2(inicio, fim) {
    try {
        
        // modo servidor
        const res = await axios.get(base + "get_eco2_alerta.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
        const data = res.data;
       

        /* const res = await axios.get(base + "get_eco2_alerta."); */
        let dados = res.data.series;

        if (!dados || dados.length === 0) {
            console.warn("Nenhum registro de CO₂ acima de 1000 ppm no período.");
            return;
        }

        // 🔥 FILTRAR PELO INTERVALO DE DATAS (FUNCIONA MESMO COM MUITOS REGISTROS)
        dados = dados.filter(item => {
            const dataItem = new Date(item.dataleitura);
            const dataInicioV = new Date(inicio);
            const dataFimV = new Date(fim);

            return dataItem >= dataInicioV && dataItem <= dataFimV;
        });

        if (dados.length === 0) {
            console.warn("Sem registros neste período.");
            return;
        }

        // 🔥 AGRUPAR POR DATA E PEGAR O MAIOR CO2 DE CADA DIA
        const agrupado = {};

        dados.forEach(item => {
            if (!agrupado[item.dataleitura]) {
                agrupado[item.dataleitura] = item.eco2;
            } else {
                if (item.eco2 > agrupado[item.dataleitura]) {
                    agrupado[item.dataleitura] = item.eco2;
                }
            }
        });

        // 🔥 MONTAR LISTA DE DATAS ORDENADAS
        let datas = Object.keys(agrupado).sort();

        // ==================================
        // 🔥 APLICAR DOWNSAMPLING SE > 60 DIAS
        // ==================================
        const diff = calcularDiferencaEmDias(inicio, fim);
        const intervalo = diff > 60 ? 5 : 1;

        if (intervalo > 1) {
            datas = downsampleDatas(datas, intervalo);
        }

        // 🔥 CATEGORIAS E VALORES
        const categorias = datas.map(d => {
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}`;
        });

        const valores = datas.map(d => agrupado[d]);

        // 🔥 CONFIGURAÇÃO DO GRÁFICO (AGORA FICA LINDO)
        const options = {
            chart: {
                type: "bar",
                height: 420,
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

            series: [
                {
                    name: "Maior CO₂ acima de 1000 ppm no dia",
                    data: valores
                }
            ],

            colors: ["#D32F2F"],

            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: "55%",
                }
            },

            dataLabels: { enabled: false },

            xaxis: {
                categories: categorias,
                labels: {
                    rotate: -45,
                    rotateAlways: true,
                    style: { fontSize: "11px" }
                }
            },

            yaxis: {
                title: { text: "ppm" },
                labels: {
                    formatter: val => `${val.toFixed(0)}`
                }
            },

            tooltip: {
                y: {
                    formatter: val => `${val.toFixed(0)} ppm`
                }
            }
        };

        const el = document.querySelector("#grafico-alerta-co2");

        if (chart_alerta_co2) {
            chart_alerta_co2.destroy();
        }

        chart_alerta_co2 = new ApexCharts(el, options);
        chart_alerta_co2.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico de CO₂ > 1000 ppm:", err);
    }
}

// Carrega automaticamente
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoAlertaCO2(minData, maxData);
});

// Botão manual
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoAlertaCO2(inicio, fim);
});
