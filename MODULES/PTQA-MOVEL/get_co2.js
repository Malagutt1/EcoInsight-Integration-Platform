import { BASE_PTQAM } from "../config.js";
const base = BASE_PTQAM;

let chart_alerta_co2 = null;

async function atualizarGraficoAlertaCO2(inicio, fim) {
    try {
        const valorCampo = document.getElementById("limiteLeituras")?.value.trim() || "";
        const limite = valorCampo === "" ? 50 : parseInt(valorCampo);
        
        // Captura a localização vinda do select de salas
        const localizacao = document.getElementById("localizacao")?.value || "";

        // Requisição focada puramente em get_co2.php para dispositivos móveis
        const res = await axios.get(base + "get_co2.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                limite: limite,
                localizacao: localizacao
            }
        });

        const data = res.data;
        const dadosSerie = Array.isArray(data.series) ? data.series : [];

        if (dadosSerie.length === 0) {
            console.warn(`Nenhum registro de CO₂ acima de 1000 ppm para a sala selecionada.`);
            if (chart_alerta_co2) {
                chart_alerta_co2.destroy();
                chart_alerta_co2 = null;
            }
            return;
        }

        // Mapeamento de categorias de Tempo (X) e Valores de Concentração (Y)
        const categoriasX = dadosSerie.map(item => {
            const [ano, mes, dia] = item.dataleitura.split("-");
            return `${dia}/${mes}/${ano} ${item.horaleitura.substring(0, 5)}`;
        });

        const seriesGrafico = [
            {
                name: "CO₂ Móvel (>1000 ppm)",
                data: dadosSerie.map(item => item.eco2)
            }
        ];

        // Definição estrita das cores solicitadas
        const cores = ["#7C5CAE"];
        const coresMarcadores = ["#654892"];

        /* =====================================================
            RENDERIZAÇÃO DO APEXCHARTS (Exclusivo Móvel)
        ===================================================== */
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
            series: seriesGrafico,
            colors: cores,
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: "55%",
                    dataLabels: { position: "top" }
                }
            },
            dataLabels: { enabled: false },
            stroke: {
                show: true,
                width: 2,
                colors: ["transparent"]
            },
            markers: {
                colors: coresMarcadores
            },
            xaxis: {
                categories: categoriasX,
                tickAmount: 12,
                labels: {
                    rotate: -45,
                    rotateAlways: true,
                    style: { fontSize: "11px" }
                }
            },
            yaxis: {
                title: { text: "Concentração (ppm)" },
                labels: {
                    formatter: val => val !== null && val !== undefined ? `${val.toFixed(0)}` : ""
                }
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: val => val !== null && val !== undefined ? `${val.toFixed(0)} ppm` : "Sem registros"
                }
            },
            legend: {
                show: true,
                position: "top"
            }
        };

        const el = document.querySelector("#grafico-alerta-co2");
        if (!el) {
            console.error("Elemento #grafico-alerta-co2 não encontrado no DOM.");
            return;
        }

        if (chart_alerta_co2) {
            chart_alerta_co2.destroy();
            chart_alerta_co2 = null;
        }

        chart_alerta_co2 = new ApexCharts(el, options);
        chart_alerta_co2.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico de alertas de CO₂:", err);
    }
}

// Escuta de eventos globais de carregamento de datas
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarGraficoAlertaCO2(minData, maxData);
});

// Filtro manual ao clicar no botão Filtrar
const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoAlertaCO2(inicio, fim);
    });
}

// Atualiza dinamicamente o gráfico ao trocar a localização/sala no select
const selectLocalizacao = document.getElementById("localizacao");
if (selectLocalizacao) {
    selectLocalizacao.addEventListener("change", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoAlertaCO2(inicio, fim);
    });
}