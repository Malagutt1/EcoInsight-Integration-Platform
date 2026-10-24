import { BASE_PTQA } from "../config.js";

const base = BASE_PTQA;
//const base = "../../JSON/";

let chart_alerta_pressao = null;

/* ======================================================
   Função auxiliar para remover o "vão" dos anos
====================================================== */
function parseDataNormalizada(data, hora) {
    // Extrai o mês e o dia da leitura original
    const [ano, mes, dia] = data.split("-");
    // Forçamos um ano fixo padrão (ex: 2026) para que ambas as séries fiquem no mesmo espaço de tempo
    return new Date(`2026-${mes}-${dia}T${hora}`).getTime();
}

/* ======================================================
   Função principal do gráfico
====================================================== */
async function atualizarGraficoAlertaPressao(inicio, fim) {

    try {
        const valorCampo = document.getElementById("limiteLeituras").value.trim();
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);
        const tipo = document.getElementById("tipoEquipamento").value;

        const res = await axios.get(
            base + "get_pressao_limite.php",
            {
                params: {
                    dataInicio: inicio,
                    dataFim: fim,
                    limite: limite,
                    tipo: tipo
                }
            }
        );

        const data = res.data;

        let seriesGrafico = [];
        let cores = [];
        let coresMarcadores = [];

        /* ======================================================
           FIXO (Dados de 2025)
        ====================================================== */
        if (tipo === "fixo") {
            if (!data.series || data.series.length === 0) {
                console.warn("Sem dados de pressão < 1000 (Fixo).");
                return;
            }

            const serie = data.series
                .map(item => ({
                    // x recebe o timestamp normalizado para sumir com o espaço em branco
                    x: parseDataNormalizada(item.dataleitura, item.horaleitura),
                    y: item.pressao,
                    // Guardamos a data original formatada para o Tooltip
                    dataReal: `${item.dataleitura.split('-').reverse().join('/')} ${item.horaleitura.substring(0, 5)}`
                }))
                .sort((a, b) => a.x - b.x);

            seriesGrafico = [
                {
                    name: "Pressão Fixo",
                    data: serie
                }
            ];

            cores = ["#0066CC"];
            coresMarcadores = ["#003d88"];
        }

        /* ======================================================
           MOVEL (Dados de 2026)
        ====================================================== */
        else if (tipo === "movel") {
            if (!data.series || data.series.length === 0) {
                console.warn("Sem dados de pressão < 1000 (Móvel).");
                return;
            }

            const serie = data.series
                .map(item => ({
                    x: parseDataNormalizada(item.dataleitura, item.horaleitura),
                    y: item.pressao,
                    dataReal: `${item.dataleitura.split('-').reverse().join('/')} ${item.horaleitura.substring(0, 5)}`
                }))
                .sort((a, b) => a.x - b.x);

            seriesGrafico = [
                {
                    name: "Pressão Móvel (<1000 hPa)",
                    data: serie
                }
            ];

            cores = ["#7C5CAE"];
            coresMarcadores = ["#654892"];
        }

        /* ======================================================
           AMBOS (Períodos distintos: 2025 vs 2026 colados)
        ====================================================== */
        else {
            const serieFixo = (data.seriesFixo || [])
                .map(item => ({
                    x: parseDataNormalizada(item.dataleitura, item.horaleitura),
                    y: item.pressao,
                    dataReal: `${item.dataleitura.split('-').reverse().join('/')} ${item.horaleitura.substring(0, 5)}`
                }))
                .sort((a, b) => a.x - b.x);

            const serieMovel = (data.seriesMovel || [])
                .map(item => ({
                    x: parseDataNormalizada(item.dataleitura, item.horaleitura),
                    y: item.pressao,
                    dataReal: `${item.dataleitura.split('-').reverse().join('/')} ${item.horaleitura.substring(0, 5)}`
                }))
                .sort((a, b) => a.x - b.x);

            if (serieFixo.length === 0 && serieMovel.length === 0) {
                console.warn("Sem dados de pressão < 1000.");
                return;
            }

            if (serieFixo.length > 0) {
                seriesGrafico.push({
                    name: "Pressão Fixo",
                    data: serieFixo
                });
            }

            if (serieMovel.length > 0) {
                seriesGrafico.push({
                    name: "Pressão Móvel ",
                    data: serieMovel
                });
            }

            cores = [
                "#0066CC",
                "#7C5CAE"
            ];

            coresMarcadores = [
                "#003d88",
                "#654892"
            ];
        }

        /* ======================================================
           Configuração do gráfico
        ====================================================== */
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

            series: seriesGrafico,

            xaxis: {
                type: "datetime",
                labels: {
                    datetimeUTC: false,
                    format: "dd/MM", // Exibe apenas Dia/Mês no eixo X para ocultar o ano unificado fictício
                    style: {
                        fontSize: "11px"
                    }
                }
            },

            dataLabels: {
                enabled: false
            },

            tooltip: {

                x: {
                    format: "dd/MM/yyyy HH:mm"
                },

                y: {
                    formatter: v =>
                        `${v.toFixed(2)} hPa`
                }
            },

            stroke: {
                curve: "smooth",
                width: 3
            },

            colors: cores,

            markers: {
                size: 3,
                colors: coresMarcadores,
                strokeColors: "#fff",
                strokeWidth: 1
            },

            grid: {
                borderColor: "#eee",
                row: {
                    colors: [
                        "#fafafa",
                        "transparent"
                    ],
                    opacity: 0.5
                }
            },

            legend: {
                show: true,
                position: "top"
            }
        };

        /* ======================================================
           Renderizar gráfico
        ====================================================== */
        const el = document.querySelector("#grafico-pressao");

        if (chart_alerta_pressao) {
            chart_alerta_pressao.destroy();
        }

        chart_alerta_pressao = new ApexCharts(el, options);
        chart_alerta_pressao.render();

    } catch (err) {
        console.error("Erro no gráfico de pressão:", err);
    }
}

/* ======================================================
   Eventos
====================================================== */

document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoAlertaPressao(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoAlertaPressao(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});