import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
let chart_tvoc = null;

/* ======================================================
   Função Global: Converter data para timestamp seguro
====================================================== */
function paraTimestamp(data, hora) {
    if (!data) return 0;
    const [ano, mes, dia] = data.split("-");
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
   GRÁFICO DE TVOC
====================================================== */
async function atualizarGraficoTVOCLimite(inicio, fim) {
    try {
        const valorCampo = document.getElementById("limiteLeituras").value.trim();
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);
        const tipoEl = document.getElementById("tipoEquipamento");
        const tipo = tipoEl ? tipoEl.value : 'ambos';

        const res = await axios.get(base + "get_tvoc_limite.php", {
            params: { dataInicio: inicio, dataFim: fim, limite: limite, tipo: tipo }
        });

        const data = res.data;
        let seriesGrafico = [];
        let cores = [];
        let coresMarcadores = [];

        const processarEixoX = (arrayOriginal) => {
            if (!arrayOriginal || arrayOriginal.length === 0) return [];
            return arrayOriginal
                .map(item => ({ x: paraTimestamp(item.dataleitura, item.horaleitura), y: Number(item.tvoc) }))
                .filter(item => !isNaN(item.x))
                .sort((a, b) => a.x - b.x); 
        };

        if (tipo === "fixo") {
            const serie = processarEixoX(data.series);
            if (!serie.length) { console.warn("Sem dados de TVOC."); return; }
            seriesGrafico = [{ name: "TVOC Fixo", data: serie }];
            cores = ["#D50000"];
            coresMarcadores = ["#9b0000"];
        } 
        else if (tipo === "movel") {
            const serie = processarEixoX(data.series);
            if (!serie.length) { console.warn("Sem dados de TVOC."); return; }
            seriesGrafico = [{ name: "TVOC Móvel", data: serie }];
            cores = ["#7C5CAE"];
            coresMarcadores = ["#654892"];
        } 
        else {
            const serieFixo = processarEixoX(data.seriesFixo);
            const serieMovel = processarEixoX(data.seriesMovel);

            if (serieFixo.length === 0 && serieMovel.length === 0) { console.warn("Sem dados de TVOC."); return; }
            if (serieFixo.length) seriesGrafico.push({ name: "TVOC Fixo", data: serieFixo });
            if (serieMovel.length) seriesGrafico.push({ name: "TVOC Móvel", data: serieMovel });

            cores = ["#D50000", "#7C5CAE"];
            coresMarcadores = ["#9b0000", "#654892"];
        }

        const options = {
            chart: { type: "area", height: 400, background: "transparent", toolbar: { show: true, tools: { download: false, selection: false, zoomin: true, zoomout: true, pan: false, reset: true, zoom: false } } },
            series: seriesGrafico,
            xaxis: { type: "datetime", labels: { datetimeUTC: false, style: { fontSize: "11px" } } },
            dataLabels: { enabled: false },
            tooltip: { x: { format: "dd/MM/yyyy HH:mm" }, y: { formatter: value => `${Number(value).toFixed(2)} ppb` } },
            stroke: { curve: "smooth", width: 3 },
            fill: { type: 'solid', opacity: 0.3 },
            colors: cores,
            markers: { size: 3, colors: coresMarcadores, strokeColors: "#fff", strokeWidth: 1 },
            grid: { borderColor: "#eee", row: { colors: ["#fafafa", "transparent"], opacity: 0.5 } },
            legend: { show: true, position: "top" }
        };

        const el = document.querySelector("#grafico-tvoc");
        if (chart_tvoc) chart_tvoc.destroy();
        chart_tvoc = new ApexCharts(el, options);
        chart_tvoc.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico TVOC limite:", err);
    }
}

/* ======================================================
   Eventos Únicos Combinados
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoTVOCLimite(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoTVOCLimite(inicio, fim);
});