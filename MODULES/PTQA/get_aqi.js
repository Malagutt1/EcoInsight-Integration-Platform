import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/"; // remover depois e voltar o servidor
let chart_aqi = null;

// ================================
// UTIL: calcular diferença em dias
// ================================
function calcularDiferencaEmDias(dataInicio, dataFim) {
    if (!dataInicio || !dataFim) return 0;
    const inicio = new Date(dataInicio);
    const fim = new Date(dataFim);
    const diff = Math.abs(fim - inicio);
    return Math.ceil(diff / (1000 * 60 * 60 * 24));
}

// ===================================
// UTIL: downsample de uma lista de datas
// (retorna strings no mesmo formato 'YYYY-MM-DD')
// ===================================
function downsampleDatas(lista, intervaloDias) {
    const resultado = [];
    let ultima = null;

    lista.forEach(dataStr => {
        const data = new Date(dataStr);

        if (!ultima) {
            resultado.push(dataStr);
            ultima = data;
        } else {
            const diff = Math.floor((data - ultima) / (1000 * 3600 * 24));
            if (diff >= intervaloDias) {
                resultado.push(dataStr);
                ultima = data;
            }
        }
    });

    return resultado;
}

// ================================
// BUSCA E RENDERIZA GRÁFICO
// ================================
async function atualizarGraficoAQI(inicio, fim) {
    try {
        // valida input
        if (!inicio || !fim) {
            console.warn("Informe dataInicio e dataFim.");
            return;
        }

        
        // modo servidor
        const res = await axios.get(base + "get_aqi.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
        const data = res.data;
       

        // modo offline (json local)
        //const res = await axios.get(base + "get_aqi.json");
        

        const AQIRUIM = Array.isArray(data.series?.AQIRUIM) ? data.series.AQIRUIM : [];
        const AQIBOM  = Array.isArray(data.series?.AQIBOM)  ? data.series.AQIBOM  : [];

        if (AQIRUIM.length === 0 && AQIBOM.length === 0) {
            console.warn("Sem dados de AQI no backend.");
            return;
        }

        // ==============================
        // AGRUPAR E CONTAR POR DATA
        // ==============================
        const agrupado = {};

        AQIBOM.forEach(item => {
            const d = item.dataleitura;
            if (!agrupado[d]) agrupado[d] = { bom: 0, ruim: 0 };
            agrupado[d].bom++;
        });

        AQIRUIM.forEach(item => {
            const d = item.dataleitura;
            if (!agrupado[d]) agrupado[d] = { bom: 0, ruim: 0 };
            agrupado[d].ruim++;
        });

        // ==============================
        // FILTRA PELO INTERVALO DE DATAS
        // ==============================
        let datas = Object.keys(agrupado)
            .filter(d => d >= inicio && d <= fim)
            .sort();

        if (datas.length === 0) {
            console.warn("Nenhuma data dentro do intervalo selecionado.");
            // limpa gráfico existente
            if (chart_aqi) {
                chart_aqi.destroy();
                chart_aqi = null;
            }
            return;
        }

        // ==========================================
        // APLICA DOWNSAMPLING (após agrupamento)
        // ==========================================
        const diffDias = calcularDiferencaEmDias(inicio, fim);
        const intervalo = diffDias > 80 ? 7 : 1;  // se for >80 dias, registros aparecem a cada 7 dias
        if (intervalo > 1) {
            datas = downsampleDatas(datas, intervalo);
        }

        // séries (contagens por data)
        const serie_bom = datas.map(d => agrupado[d]?.bom ?? 0);
        const serie_ruim = datas.map(d => agrupado[d]?.ruim ?? 0);

        // datas formatadas para labels
        const datasFormatadas = datas.map(d => {
            const parts = d.split("-");
            if (parts.length === 3) {
                const [ano, mes, dia] = parts;
                return `${dia}/${mes}/${ano}`;
            }
            return d;
        });

        // ==============================
        // CONFIGURAÇÃO DO GRÁFICO
        // ==============================
        const options = {
            chart: {
                type: "bar",
                stacked: true,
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

            plotOptions: {
                bar: {
                    horizontal: true, // deitado
                    borderRadius: 3
                }
            },

            series: [
                {
                    name: "AQI Ruim (AQI ≥ 4)",
                    data: serie_ruim
                },
                {
                    name: "AQI Bom (AQI = 1)",
                    data: serie_bom
                }
            ],

            xaxis: {
                categories: datasFormatadas,
                labels: { 
                    style: { fontSize: "11px" }
                }
            },

            colors: [
                "#D32F2F", // vermelho (ruim)
                "#4CAF50"  // verde (bom)
            ],

            fill: {
                opacity: 1
            },

            legend: {
                position: "top",
                horizontalAlign: "left"
            },

            tooltip: {
                x: {
                    formatter: (_, opts) => datasFormatadas[opts.dataPointIndex]
                },
                y: {
                    formatter: val => `${val} registros`
                }
            },

            dataLabels: {
                enabled: false
            }
        };

        // ==============================
        // RENDERIZAÇÃO
        // ==============================
        const el = document.querySelector("#grafico-aqi");
        if (!el) {
            console.error("Elemento #grafico-aqi não encontrado no DOM.");
            return;
        }

        if (chart_aqi) {
            chart_aqi.destroy();
            chart_aqi = null;
        }

        chart_aqi = new ApexCharts(el, options);
        chart_aqi.render();

    } catch (error) {
        console.error("Erro ao buscar AQI:", error);
    }
}

// Evento global vindo do main.js (caso exista)
document.addEventListener("datasCarregadas", e => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarGraficoAQI(minData, maxData);
});

// Botão de filtro manual (se existir)
const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoAQI(inicio, fim);
    });
}
