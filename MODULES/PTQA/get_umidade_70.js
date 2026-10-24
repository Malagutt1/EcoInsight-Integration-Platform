import { BASE_PTQA } from "../config.js";

const base = BASE_PTQA;
let chart_umidade = null;

/* ======================================================
   Converter data para timestamp com proteção contra erros
====================================================== */
function paraTimestamp(data, hora) {
    if (!data) return 0;
    const [ano, mes, dia] = data.split("-");
    // Previne quebras caso o banco mande um horário sem segundos
    const [h, m, s] = (hora || "00:00:00").split(":");

    return new Date(
        Number(ano),
        Number(mes) - 1,
        Number(dia),
        Number(h || 0),
        Number(m || 0),
        Number(s || 0)
    ).getTime();
}

/* ======================================================
   Função principal do gráfico
====================================================== */
async function atualizarGraficoUmidade(inicio, fim) {

    try {
        const valorCampo = document.getElementById("limiteLeituras").value.trim();
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);
        const tipo = document.getElementById("tipoEquipamento").value;

        const res = await axios.get(base + "get_umidade_70.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                limite: limite,
                tipo: tipo
            }
        });

        const data = res.data;
        let seriesGrafico = [];
        let cores = [];
        let coresMarcadores = [];

        // Função utilitária para garantir um eixo X perfeito e livre de 'NaN'
        const processarEixoX = (arrayOriginal) => {
            if (!arrayOriginal || arrayOriginal.length === 0) return [];
            return arrayOriginal
                .map(item => ({
                    x: paraTimestamp(item.dataleitura, item.horaleitura),
                    y: Number(item.umidade)
                }))
                .filter(item => !isNaN(item.x)) // Fundamental: Protege o gráfico de bugar e desenhar para trás
                .sort((a, b) => a.x - b.x); 
        };

        /* ======================================================
           FIXO
        ====================================================== */
        if (tipo === "fixo") {
            const serie = processarEixoX(data.series);
            if (!serie.length) { console.warn("Sem dados."); return; }

            seriesGrafico = [{ name: "PTQA Fixo", data: serie }];
            cores = ["#0077CC"];
            coresMarcadores = ["#005a99"];
        }

        /* ======================================================
           MOVEL
        ====================================================== */
        else if (tipo === "movel") {
            const serie = processarEixoX(data.series);
            if (!serie.length) { console.warn("Sem dados."); return; }

            seriesGrafico = [{ name: "PTQA Móvel", data: serie }];
            cores = ["#7C5CAE"];
            coresMarcadores = ["#654892"];
        }

        /* ======================================================
           AMBOS
        ====================================================== */
        else {
            const serieFixo = processarEixoX(data.seriesFixo);
            const serieMovel = processarEixoX(data.seriesMovel);

            if (serieFixo.length === 0 && serieMovel.length === 0) {
                console.warn("Sem dados.");
                return;
            }

            if (serieFixo.length) {
                seriesGrafico.push({ name: "PTQA Fixo", data: serieFixo });
            }
            if (serieMovel.length) {
                seriesGrafico.push({ name: "PTQA Móvel", data: serieMovel });
            }

            cores = ["#0077CC", "#7C5CAE"];
            coresMarcadores = ["#005a99", "#654892"];
        }

        const options = {
            chart: {
                type: "area",
                height: 400,
                background: "transparent",
                toolbar: {
                    show: true,
                    tools: { download: false, selection: false, zoomin: true, zoomout: true, pan: false, reset: true, zoom: false }
                }
            },
            series: seriesGrafico,
            xaxis: {
                type: "datetime",
                labels: {
                    datetimeUTC: false,
                    style: { fontSize: "11px" }
                }
            },
            dataLabels: { enabled: false },
            tooltip: {
                x: { format: "dd/MM/yyyy HH:mm" },
                y: { formatter: value => `${Number(value).toFixed(2)} %` }
            },
            stroke: {
                curve: "smooth", 
                width: 2
            },
            fill: {
                type: 'solid',
                opacity: 0.3 // Deixa os preenchimentos semi-transparentes para não esconderem um ao outro
            },
            colors: cores,
            markers: {
                size: 3,
                colors: coresMarcadores,
                strokeColors: "#fff",
                strokeWidth: 1
            },
            grid: { borderColor: "#eee" },
            legend: { show: true, position: "top" }
        };

        const el = document.querySelector("#grafico-umidade");
        if (chart_umidade) {
            chart_umidade.destroy();
        }

        chart_umidade = new ApexCharts(el, options);
        chart_umidade.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico Umidade:", err);
    }
}

/* ======================================================
   Eventos
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoUmidade(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoUmidade(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});