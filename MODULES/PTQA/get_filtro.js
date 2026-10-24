import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
let chart_resumo = null;

// Atualizar gráfico
async function atualizarGraficoResumo(inicio, fim) {
    try {
        // Captura o select de equipamentos da tela de forma dinâmica
        let tipo = document.getElementById("tipoEquipamento")?.value || "ambos";

        const res = await axios.get(base + "get_filtro.php", {
            params: { dataInicio: inicio, dataFim: fim, tipo: tipo }
        });
        const data = res.data.series;

        if (!data || data.length === 0) {
            console.warn("Nenhum dado retornado.");
            if (chart_resumo) chart_resumo.destroy();
            return;
        }

        // =====================================================
        // 1. CALCULAR MÉDIAS (INCLUINDO UMIDADE)
        // =====================================================
        let somaTemp = 0, somaCO2 = 0, somaTVOC = 0, somaPressao = 0, somaUmidade = 0, somaAQI = 0;
        let contTemp = 0, contCO2 = 0, contTVOC = 0, contPressao = 0, contUmidade = 0, contAQI = 0;

        data.forEach(item => {
            if (item.temperatura !== null && !isNaN(item.temperatura)) { somaTemp += item.temperatura; contTemp++; }
            if (item.eco2 !== null && !isNaN(item.eco2)) { somaCO2 += item.eco2; contCO2++; }
            if (item.tvoc !== null && !isNaN(item.tvoc)) { somaTVOC += item.tvoc; contTVOC++; }
            if (item.pressao !== null && !isNaN(item.pressao)) { somaPressao += item.pressao; contPressao++; }
            if (item.umidade !== null && !isNaN(item.umidade)) { somaUmidade += item.umidade; contUmidade++; }
            if (item.aqi !== null && !isNaN(item.aqi)) { somaAQI += item.aqi; contAQI++; }
        });

        const medias = {
            temp: contTemp ? parseFloat((somaTemp / contTemp).toFixed(2)) : 0,
            eco2: contCO2 ? parseFloat((somaCO2 / contCO2).toFixed(2)) : 0,
            tvoc: contTVOC ? parseFloat((somaTVOC / contTVOC).toFixed(2)) : 0,
            pressao: contPressao ? parseFloat((somaPressao / contPressao).toFixed(2)) : 0,
            umidade: contUmidade ? parseFloat((somaUmidade / contUmidade).toFixed(2)) : 0,
            aqi: contAQI ? parseFloat((somaAQI / contAQI).toFixed(2)) : 0,
        };

        // =====================================================
        // 2. SÉRIES DO DONUT (COM VALORES REAIS DO SEU LAYOUT)
        // =====================================================
        const valores = [
            medias.temp,
            medias.eco2,
            medias.tvoc,
            medias.pressao,
            medias.umidade,
            medias.aqi
        ];

        const labels = [
            "Temperatura média",
            "CO₂ médio",
            "TVOC médio",
            "Pressão média",
            "Umidade média",
            "AQI médio"
        ];

        const unidades = ["°C", "ppm", "ppb", "hPa", "%", "AQI"];

        // =====================================================
        // 3. CONFIGURAÇÃO EXATA DO SEU LAYOUT PREFERIDO
        // =====================================================
        const options = {
            chart: {
                type: "donut",
                height: 350,
                background: "transparent",
                toolbar: { show: false }
            },

            series: valores, // Gráfico gerado de forma nativa sobre os dados reais
            labels: labels,

            colors: [
                "#009F54", // Verde
                "#D32F2F", // Vermelho
                "#b76f03", // Marrom/Laranja
                "#00663A", // Verde Escuro
                "#008FFB", // Azul para Umidade
                "#FFC107"  // Amarelo
            ],

            dataLabels: { enabled: false },

            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: "Resumo",
                                formatter: () => "Período"
                            }
                        }
                    }
                }
            },
            fill: {
                type: 'gradient',
                opacity: 0.9
            },

            legend: {
                position: "bottom",
                fontSize: "13px",
                formatter: function (val, opts) {
                    const valor = opts.w.globals.series[opts.seriesIndex];
                    return `${val} - ${valor.toFixed(2)} ${unidades[opts.seriesIndex]}`;
                }
            },

            tooltip: {
                y: {
                    formatter: function (val, opts) {
                        return `${val.toFixed(2)} ${unidades[opts.seriesIndex]}`;
                    }
                }
            },
            stroke: { width: 0 }
        };

        // =====================================================
        // 4. RENDERIZAR
        // =====================================================
        const el = document.querySelector("#grafico-resumo");

        if (chart_resumo) {
            chart_resumo.destroy();
            chart_resumo = null;
        }

        chart_resumo = new ApexCharts(el, options);
        chart_resumo.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}

// evento global do main.js
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoResumo(minData, maxData);
});

// botão de filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoResumo(inicio, fim);
});