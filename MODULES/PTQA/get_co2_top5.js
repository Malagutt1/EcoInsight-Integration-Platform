import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
let chart_top5_co2 = null;

async function atualizarGraficoTop5CO2(dataInicio) {
    try {
        let tipo = document.getElementById("tipoEquipamento").value;
        if (!tipo || tipo === "") {
            tipo = "ambos";
        }

        const res = await axios.get(base + "get_co2_top5.php", {
            params: { 
                dataInicio: dataInicio,
                tipo: tipo
            }
        });
        
        const data = res.data;

        let seriesGrafico = [];
        let categoriasX = [];
        let cores = [];
        let mostrarLegenda = false;

        /* =====================================================
           MODO: APENAS FIXO OU APENAS MOVEL
        ===================================================== */
        if (tipo === "fixo" || tipo === "movel") {
            const dados = data.series || [];

            if (dados.length === 0) {
                console.warn("Nenhum dado encontrado para Top 5 CO2.");
                if (chart_top5_co2) chart_top5_co2.destroy();
                return;
            }

            // Garante ordenação decrescente do pior dia para o melhor
            dados.sort((a, b) => b.media_eco2 - a.media_eco2);

            categoriasX = dados.map(item => {
                const [ano, mes, dia] = item.dataleitura.split("-");
                return `${dia}/${mes}`;
            });

            seriesGrafico = [{
                name: `Média CO₂ ${tipo === "movel" ? "Móvel" : "Fixo"}`,
                data: dados.map(item => item.media_eco2)
            }];

            cores = [tipo === "movel" ? "#7C5CAE" : "#E53935"];
            mostrarLegenda = false;
        } 
        /* =====================================================
           MODO: AMBOS (Junta os piores dias de ambos de forma justa)
        ===================================================== */
        else {
            const dadosFixo = data.seriesFixo || [];
            const dadosMovel = data.seriesMovel || [];

            if (dadosFixo.length === 0 && dadosMovel.length === 0) {
                console.warn("Nenhum dado encontrado para Top 5 CO2.");
                if (chart_top5_co2) chart_top5_co2.destroy();
                return;
            }

            // Une todas as datas distintas que aparecem nos dois Top 5
            const todasDatas = [];
            dadosFixo.forEach(item => todasDatas.push(item.dataleitura));
            dadosMovel.forEach(item => todasDatas.push(item.dataleitura));

            // Ordena as datas cronologicamente para o gráfico fazer sentido na leitura
            const datasUnicas = [...new Set(todasDatas)].sort();

            categoriasX = datasUnicas.map(d => {
                const [ano, mes, dia] = d.split("-");
                return `${dia}/${mes}`;
            });

            // Mapeia os valores correspondentes de cada um na linha do tempo gerada
            const valoresFixo = datasUnicas.map(d => {
                const ponto = dadosFixo.find(item => item.dataleitura === d);
                return ponto ? ponto.media_eco2 : null; // null oculta a barra caso esse dia não seja top 5 dele
            });

            const valoresMovel = datasUnicas.map(d => {
                const ponto = dadosMovel.find(item => item.dataleitura === d);
                return ponto ? ponto.media_eco2 : null;
            });

            seriesGrafico = [
                { name: "Média CO₂ Fixo (Seu Top 5)", data: valoresFixo },
                { name: "Média CO₂ Móvel (Seu Top 5)", data: valoresMovel }
            ];

            cores = ["#0066CC", "#7C5CAE"];
            mostrarLegenda = true;
        }

        /* =====================================================
           CONFIGURAÇÃO DO GRÁFICO
        ===================================================== */
        const options = {
            chart: {
                type: "bar",
                height: 400,
                background: "transparent",
                toolbar: { show: false }
            },
            series: seriesGrafico,
            colors: cores,
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: tipo === "ambos" ? "65%" : "40%",
                    dataLabels: { position: "top" }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: val => (val !== null && val > 0) ? val.toFixed(1) : "",
                style: {
                    fontSize: "10px",
                    fontWeight: "bold",
                    colors: ["#333"]
                },
                offsetY: -20
            },
            xaxis: {
                categories: categoriasX,
                labels: {
                    style: { fontSize: "11px", fontWeight: "bold" }
                }
            },
            yaxis: {
                title: { text: "Concentração Média (ppm)" },
                labels: {
                    formatter: val => val !== null ? val.toFixed(0) : ""
                }
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: val => val !== null ? `${val.toFixed(2)} ppm` : "Não listado no Top 5"
                }
            },
            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            },
            legend: {
                show: mostrarLegenda,
                position: "top"
            }
        };

        const el = document.querySelector("#grafico-top5-co2");

        if (chart_top5_co2) {
            chart_top5_co2.destroy();
            chart_top5_co2 = null;
        }

        chart_top5_co2 = new ApexCharts(el, options);
        chart_top5_co2.render();

    } catch (err) {
        console.error("Erro ao gerar gráfico de Top 5 CO2:", err);
    }
}

// Evento global vindo do main.js
document.addEventListener("datasCarregadas", e => {
    const { minData } = e.detail;
    atualizarGraficoTop5CO2(minData);
});

// Botão manual de filtrar
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    atualizarGraficoTop5CO2(inicio);
});