import { BASE_PTQAM } from "../config.js";
const base = BASE_PTQAM;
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
// BUSCA E RENDERIZA GRÁFICO (Exclusivo Móvel por Localização)
// ================================
async function atualizarGraficoAQI(inicio, fim) {
    try {
        // valida input
        if (!inicio || !fim) {
            console.warn("Informe dataInicio e dataFim.");
            return;
        }
        
        const valorCampo = document.getElementById("limiteLeituras")?.value.trim() || "";
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);
        
        // Captura a localização vinda do select de salas
        const localizacao = document.getElementById("localizacao")?.value || "";

        // Requisição focada no endpoint exclusivo móvel com localização
        const res = await axios.get(base + "get_aqi.php", {
            params: { 
                dataInicio: inicio, 
                dataFim: fim, 
                limite: limite, 
                localizacao: localizacao 
            }
        });
        const data = res.data;

        // O novo backend unificou e amostragem retorna tudo em data.series
        const seriesRecebidas = Array.isArray(data.series) ? data.series : [];

        if (seriesRecebidas.length === 0) {
            console.warn("Sem dados de AQI móvel no backend.");
            if (chart_aqi) {
                chart_aqi.destroy();
                chart_aqi = null;
            }
            return;
        }

        // ==============================
        // AGRUPAR E CONTAR POR DATA
        // ==============================
        const agrupado = {};

        seriesRecebidas.forEach(item => {
            const d = item.dataleitura;
            const v = parseInt(item.aqi);
            
            if (!agrupado[d]) agrupado[d] = { bom: 0, medio: 0, ruim: 0 };
            
            if (v >= 1 && v <= 2) {
                agrupado[d].bom++;
            } else if (v === 3) {
                agrupado[d].medio++;
            } else if (v >= 4 && v <= 5) {
                agrupado[d].ruim++;
            }
        });

        // ==============================
        // FILTRA PELO INTERVALO DE DATAS
        // ==============================
        let datas = Object.keys(agrupado)
            .filter(d => d >= inicio && d <= fim)
            .sort();

        if (datas.length === 0) {
            console.warn("Nenhuma data dentro do intervalo selecionado.");
            if (chart_aqi) {
                chart_aqi.destroy();
                chart_aqi = null;
            }
            return;
        }

        // ==========================================
        // APLICA DOWNSAMPLING (após agrupamento)
        // ==========================================
        const MAX_LINHAS = 20;  // máximo de barras a renderizar
        let intervalo = 1;
        
        if (datas.length > MAX_LINHAS) {
            intervalo = Math.ceil(datas.length / MAX_LINHAS);
        }
        
        if (intervalo > 1) {
            datas = downsampleDatas(datas, intervalo);
        }

        // Séries extraídas do objeto agrupado
        const serie_bom   = datas.map(d => agrupado[d]?.bom ?? 0);
        const serie_medio = datas.map(d => agrupado[d]?.medio ?? 0);
        const serie_ruim  = datas.map(d => agrupado[d]?.ruim ?? 0);

        // Formatação de labels (DD/MM/YYYY)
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
                    horizontal: true, // Gráfico deitado
                    borderRadius: 4,
                    barHeight: '70%'
                }
            },

            series: [
                {
                    name: "AQI Bom (AQI 1-2)",
                    data: serie_bom
                },
                {
                    name: "AQI Médio (AQI = 3)",
                    data: serie_medio
                },
                {
                    name: "AQI Ruim (AQI ≥ 4)",
                    data: serie_ruim
                }
            ],

            xaxis: {
                categories: datasFormatadas,
                labels: { 
                    style: { fontSize: "11px" }
                }
            },

            /* -----------------------------------------------------------
               PALETA DINÂMICA DO ROXO (Colorida / Neon Tecnológico):
               Bom: Verde Ciano/Neon refrescante
               Médio: Roxo Vibrante Claro (Identidade PTQA Móvel)
               Ruim: Magenta/Fúcsia Escuro Intenso
            ----------------------------------------------------------- */
            colors: [
                "#00E676", // Verde Ciano Neon (Seguro / Bom)
                "#7C5CAE", // Roxo Clássico PTQA Móvel (Atenção / Médio)
                "#D500F9"  // Magenta/Fúcsia Neon Intenso (Perigo / Ruim)
            ],

            fill: {
                opacity: 0.95
            },

            legend: {
                position: "top",
                horizontalAlign: "left",
                labels: {
                    useSeriesColors: false
                }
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
        console.error("Erro ao buscar AQI móvel:", error);
    }
}

// Evento global disparado no carregamento da página
document.addEventListener("datasCarregadas", e => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarGraficoAQI(minData, maxData);
});

// Botão de filtro manual por clique
const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoAQI(inicio, fim);
    });
}

// Atualiza dinamicamente o gráfico ao trocar a sala (localização) no select
const selectLocalizacao = document.getElementById("localizacao");
if (selectLocalizacao) {
    selectLocalizacao.addEventListener("change", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarGraficoAQI(inicio, fim);
    });
}