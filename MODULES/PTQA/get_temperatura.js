import { BASE_PTQA } from "../config.js";

const base = BASE_PTQA;
//const base = "../../JSON/";

let chart_temp = null;

/* ======================================================
   Função principal do gráfico
====================================================== */
async function atualizarGraficoTemperatura(inicio, fim) {

    try {

        const valorCampo =
            document.getElementById("limiteLeituras").value.trim();

        const limite =
            valorCampo === "" ? 150 : parseInt(valorCampo);

        const tipo =
            document.getElementById("tipoEquipamento").value;

        const res = await axios.get(
            base + "get_temperatura.php",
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
           FIXO
        ====================================================== */
        if (tipo === "fixo") {

            if (!data.series || data.series.length === 0) {
                console.warn("Sem dados.");
                return;
            }

            const serie = data.series
                .map(item => ({
                    x: `${item.dataleitura} ${item.horaleitura}`,
                    y: item.temperatura
                }))
                .sort(
                    (a, b) =>
                        new Date(a.x) -
                        new Date(b.x)
                );

            seriesGrafico = [
                {
                    name: "PTQA Fixo",
                    data: serie
                }
            ];

            cores = ["#FF8F00"];
            coresMarcadores = ["#b76f03"];
        }

        /* ======================================================
           MOVEL
        ====================================================== */
        else if (tipo === "movel") {

            if (!data.series || data.series.length === 0) {
                console.warn("Sem dados.");
                return;
            }

            const serie = data.series
                .map(item => ({
                    x: `${item.dataleitura} ${item.horaleitura}`,
                    y: item.temperatura
                }))
                .sort(
                    (a, b) =>
                        new Date(a.x) -
                        new Date(b.x)
                );

            seriesGrafico = [
                {
                    name: "PTQA Móvel",
                    data: serie
                }
            ];

            cores = ["#7C5CAE"];
            coresMarcadores = ["#654892"];
        }

        /* ======================================================
           AMBOS
        ====================================================== */
        else {

            const serieFixo =
                (data.seriesFixo || [])
                    .map(item => ({
                        x: `${item.dataleitura} ${item.horaleitura}`,
                        y: item.temperatura
                    }))
                    .sort(
                        (a, b) =>
                            new Date(a.x) -
                            new Date(b.x)
                    );

            const serieMovel =
                (data.seriesMovel || [])
                    .map(item => ({
                        x: `${item.dataleitura} ${item.horaleitura}`,
                        y: item.temperatura
                    }))
                    .sort(
                        (a, b) =>
                            new Date(a.x) -
                            new Date(b.x)
                    );

            if (
                serieFixo.length === 0 &&
                serieMovel.length === 0
            ) {
                console.warn("Sem dados.");
                return;
            }

            if (serieFixo.length > 0) {
                seriesGrafico.push({
                    name: "PTQA Fixo",
                    data: serieFixo
                });
            }

            if (serieMovel.length > 0) {
                seriesGrafico.push({
                    name: "PTQA Móvel",
                    data: serieMovel
                });
            }

            cores = [
                "#FF8F00",
                "#7C5CAE"
            ];

            coresMarcadores = [
                "#b76f03",
                "#654892"
            ];
        }

        //console.log(data.estatisticas);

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

                    format: "dd/MM/yyyy HH:mm",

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
                        `${v.toFixed(2)} °C`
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

        const el =
            document.querySelector(
                "#grafico-temperatura"
            );

        if (chart_temp) {
            chart_temp.destroy();
        }

        chart_temp =
            new ApexCharts(el, options);

        chart_temp.render();

    } catch (err) {

        console.error(
            "Erro no gráfico de temperatura:",
            err
        );
    }
}

/* ======================================================
   Eventos
====================================================== */

document.addEventListener(
    "datasCarregadas",
    (e) => {

        atualizarGraficoTemperatura(
            e.detail.minData,
            e.detail.maxData
        );
    }
);

document
    .getElementById("filtrar")
    .addEventListener(
        "click",
        () => {

            atualizarGraficoTemperatura(
                document.getElementById(
                    "dataInicio"
                ).value,

                document.getElementById(
                    "dataFim"
                ).value
            );
        }
    );