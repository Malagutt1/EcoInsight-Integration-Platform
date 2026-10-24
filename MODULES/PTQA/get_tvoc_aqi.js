import { BASE_PTQA } from "../config.js";

const base = BASE_PTQA;

let chart_tvoc = null;

async function atualizarGraficoTVOC(inicio, fim) {

    try {

        const tipo =
            document.getElementById("tipoEquipamento").value;

        const res = await axios.get(
            base + "get_tvoc_aqi.php",
            {
                params: {
                    dataInicio: inicio,
                    dataFim: fim,
                    tipo: tipo
                }
            }
        );

        const data = res.data;

        let options = null;

        /* ======================================================
           FIXO OU MOVEL
        ====================================================== */
        if (data.series) {

            if (data.series.length === 0) {
                console.warn("Sem dados.");
                return;
            }

            const categoriasAQI =
                data.series.map(
                    item => `AQI ${item.aqi}`
                );

            const tvocValores =
                data.series.map(
                    item => item.tvoc_medio
                );

            const coresAQI = [
                "#3CB043",
                "#7CD420",
                "#FFD600",
                "#FF8F00",
                "#FF5252",
                "#D50000"
            ];

            const cores =
                data.series.map(
                    item => coresAQI[item.aqi] || "#888"
                );

            options = {

                chart: {
                    type: "bar",
                    height: 400,
                    background: "transparent",
                    toolbar: {
                        show: true
                    }
                },

                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 5,
                        distributed: true
                    }
                },

                series: [
                    {
                        name: "TVOC Médio (ppb)",
                        data: tvocValores
                    }
                ],

                xaxis: {
                    categories: categoriasAQI,
                    title: {
                        text: "TVOC Médio (ppb)"
                    }
                },

                colors: cores,

                dataLabels: {
                    enabled: true,
                    formatter: val =>
                        `${val.toFixed(2)} ppb`
                },

                tooltip: {
                    y: {
                        formatter: val =>
                            `${val.toFixed(2)} ppb`
                    }
                }
            };
        }

        /* ======================================================
           AMBOS
        ====================================================== */
        else {

            const categoriasAQI =
                ["AQI 1", "AQI 2", "AQI 3", "AQI 4", "AQI 5"];

            const tvocFixo =
                [0, 0, 0, 0, 0];

            const tvocMovel =
                [0, 0, 0, 0, 0];

            (data.seriesFixo || [])
                .forEach(item => {

                    tvocFixo[item.aqi - 1] =
                        item.tvoc_medio;
                });

            (data.seriesMovel || [])
                .forEach(item => {

                    tvocMovel[item.aqi - 1] =
                        item.tvoc_medio;
                });

            options = {

                chart: {
                    type: "bar",
                    height: 400,
                    background: "transparent",
                    toolbar: {
                        show: true
                    }
                },

                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 5
                    }
                },

                series: [
                    {
                        name: "PTQA Fixo",
                        data: tvocFixo
                    },
                    {
                        name: "PTQA Móvel",
                        data: tvocMovel
                    }
                ],

                xaxis: {
                    categories: categoriasAQI,
                    title: {
                        text: "TVOC Médio (ppb)"
                    }
                },

                colors: [
                    "#0077CC",
                    "#7C5CAE"
                ],

                dataLabels: {
                    enabled: true,
                    formatter: val =>
                        `${val.toFixed(2)} ppb`
                },

                tooltip: {
                    y: {
                        formatter: val =>
                            `${val.toFixed(2)} ppb`
                    }
                },

                legend: {
                    show: true,
                    position: "top"
                }
            };
        }

        const el =
            document.querySelector(
                "#grafico-tvoc-aqi"
            );

        if (chart_tvoc) {
            chart_tvoc.destroy();
        }

        chart_tvoc =
            new ApexCharts(el, options);

        chart_tvoc.render();

    } catch (err) {

        console.error(
            "Erro ao carregar gráfico TVOC:",
            err
        );
    }
}

/* ======================================================
   EVENTOS
====================================================== */

document.addEventListener(
    "datasCarregadas",
    (e) => {

        atualizarGraficoTVOC(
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

            atualizarGraficoTVOC(
                document.getElementById("dataInicio").value,
                document.getElementById("dataFim").value
            );
        }
    );