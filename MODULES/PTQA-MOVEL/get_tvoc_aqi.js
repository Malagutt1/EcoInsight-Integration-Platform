import { BASE_PTQAM } from "../config.js";
const base = BASE_PTQAM;

let chart_tvoc = null;

async function atualizarGraficoTVOC(inicio, fim) {
    try {
        // Captura a localização vinda do select global de salas
        const localizacao = document.getElementById("localizacao")?.value || "";

        const res = await axios.get(base + "get_tvoc_aqi.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                localizacao: localizacao
            }
        });

        const data = res.data;
        const dadosSerie = Array.isArray(data.series) ? data.series : [];

        if (dadosSerie.length === 0) {
            console.warn("Sem dados de TVOC para o filtro selecionado.");
            if (chart_tvoc) {
                chart_tvoc.destroy();
                chart_tvoc = null;
            }
            return;
        }

        // Mapeia os dados do dispositivo móvel para as barras horizontais
        const categoriasAQI = dadosSerie.map(item => `AQI ${item.aqi}`);
        const tvocValores = dadosSerie.map(item => item.tvoc_medio);

        // Aplicação estrita das cores solicitadas
        const cores = ["#7C5CAE"];
        const coresMarcadores = ["#654892"];

        const options = {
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
                    distributed: false // Definido como false para aplicar a cor uniforme do móvel na série inteira
                }
            },
            series: [
                {
                    name: "TVOC Médio Movel",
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
            markers: {
                colors: coresMarcadores
            },
            dataLabels: {
                enabled: true,
                formatter: val => `${val.toFixed(2)} ppb`
            },
            tooltip: {
                y: {
                    formatter: val => `${val.toFixed(2)} ppb`
                }
            }
        };

        const el = document.querySelector("#grafico-tvoc-aqi");
        if (!el) {
            console.error("Elemento #grafico-tvoc-aqi não encontrado no DOM.");
            return;
        }

        if (chart_tvoc) {
            chart_tvoc.destroy();
            chart_tvoc = null;
        }

        chart_tvoc = new ApexCharts(el, options);
        chart_tvoc.render();

    } catch (err) {
        console.error("Erro ao carregar gráfico TVOC:", err);
    }
}

/* ======================================================
    EVENTOS DO DOM
====================================================== */

// Escuta o disparo global do carregamento de datas iniciais
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarGraficoTVOC(minData, maxData);
});

// Atualização manual pelo botão de Filtrar
const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoTVOC(inicio, fim);
    });
}

// Escuta a alteração dinâmica no select de salas/localização
const selectLocalizacao = document.getElementById("localizacao");
if (selectLocalizacao) {
    selectLocalizacao.addEventListener("change", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoTVOC(inicio, fim);
    });
}