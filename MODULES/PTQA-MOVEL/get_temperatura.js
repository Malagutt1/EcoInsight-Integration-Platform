import { BASE_PTQAM } from "../config.js";

const base = BASE_PTQAM;
let chart_temp = null;

/* ======================================================
   Converter data para timestamp com proteção contra erros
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
   Função principal do gráfico (Exclusivo Móvel por Localização)
====================================================== */
async function atualizarGraficoTemperatura(inicio, fim) {

    try {
        const valorCampo = document.getElementById("limiteLeituras").value.trim();
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);
        
        // Captura a localização vinda do select de salas
        const localizacao = document.getElementById("localizacao").value;

        // Requisição focada no arquivo de temperatura móvel
        const res = await axios.get(base + "get_temperatura.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                limite: limite,
                localizacao: localizacao
            }
        });

        const data = res.data;

        // Função utilitária para garantir um eixo X perfeito e livre de 'NaN'
        const processarEixoX = (arrayOriginal) => {
            if (!arrayOriginal || arrayOriginal.length === 0) return [];
            return arrayOriginal
                .map(item => ({
                    x: paraTimestamp(item.dataleitura, item.horaleitura),
                    y: Number(item.temperatura)
                }))
                .filter(item => !isNaN(item.x)) 
                .sort((a, b) => a.x - b.x); 
        };

        const serieMovel = processarEixoX(data.series);
        
        if (!serieMovel.length) { 
            console.warn("Sem dados para a Temperatura Móvel."); 
            if (chart_temp) chart_temp.destroy();
            return; 
        }

        // Configuração direta das séries e cores para o dispositivo Móvel
        const seriesGrafico = [{ name: "PTQA Móvel", data: serieMovel }];
        const cores = ["#7C5CAE"];
        const coresMarcadores = ["#654892"];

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
                    tools: { download: false, selection: false, zoomin: true, zoomout: true, pan: false, reset: true, zoom: false }
                }
            },
            series: seriesGrafico,
            xaxis: {
                type: "datetime",
                labels: {
                    datetimeUTC: false,
                    format: "dd/MM/yyyy HH:mm",
                    style: { fontSize: "11px" }
                }
            },
            dataLabels: { enabled: false },
            tooltip: {
                x: { format: "dd/MM/yyyy HH:mm" },
                y: { formatter: v => `${v.toFixed(2)} °C` }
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
                    colors: ["#fafafa", "transparent"],
                    opacity: 0.5
                }
            },
            legend: { show: true, position: "top" }
        };

        /* ======================================================
           Renderizar gráfico
        ====================================================== */
        const el = document.querySelector("#grafico-temperatura");

        if (chart_temp) {
            chart_temp.destroy();
        }

        chart_temp = new ApexCharts(el, options);
        chart_temp.render();

    } catch (err) {
        console.error("Erro no gráfico de temperatura:", err);
    }
}

/* ======================================================
   Eventos
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoTemperatura(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoTemperatura(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});

// Atualiza dinamicamente o gráfico ao trocar a sala (localização)
document.getElementById("localizacao").addEventListener("change", () => {
    atualizarGraficoTemperatura(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});