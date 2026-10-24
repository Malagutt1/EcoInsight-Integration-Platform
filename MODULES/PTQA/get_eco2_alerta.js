import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;

let chart_alerta_co2 = null;

async function atualizarGraficoAlertaCO2(inicio, fim) {
    try {
        const valorCampo = document.getElementById("limiteLeituras").value.trim();
        const limite = valorCampo === "" ? 50 : parseInt(valorCampo);

        // Pega o tipo e garante que se não for fixo/movel, trate como 'ambos'
        let tipo = document.getElementById("tipoEquipamento").value;
        if (!tipo || tipo === "") {
            tipo = "ambos";
        }

        const res = await axios.get(base + "get_eco2_alerta.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                limite: limite,
                tipo: tipo
            }
        });

        const data = res.data;

        let seriesGrafico = [];
        let categoriasX = [];
        let cores = [];

        /* =====================================================
           VERIFICAÇÃO DINÂMICA DO FORMATO DE RETORNO DO JSON
        ===================================================== */
        const temEstruturaAmbos = data.seriesFixo !== undefined || data.seriesMovel !== undefined;

        if (tipo === "fixo" || tipo === "movel" || !temEstruturaAmbos) {
            // Se o backend mandou como estrutura de par único ou forçado pela tela
            const dadosSerie = data.series || data.seriesFixo || data.seriesMovel || [];

            if (dadosSerie.length === 0) {
                console.warn(`Nenhum registro de CO₂ acima de 1000 ppm para o filtro selecionado.`);
                if (chart_alerta_co2) chart_alerta_co2.destroy();
                return;
            }

            categoriasX = dadosSerie.map(item => {
                const [ano, mes, dia] = item.dataleitura.split("-");
                return `${dia}/${mes}/${ano} ${item.horaleitura.substring(0, 5)}`;
            });

            seriesGrafico = [
                {
                    name: `CO₂ ${tipo === "movel" ? "Móvel" : "Fixo"} (>1000 ppm)`,
                    data: dadosSerie.map(item => item.eco2)
                }
            ];

            cores = [tipo === "movel" ? "#7C5CAE" : "#0066CC"];
        }
        /* =====================================================
           MODO: AMBOS TRATADO COM SEGURANÇA
        ===================================================== */
        else {
            const dadosFixo = data.seriesFixo || [];
            const dadosMovel = data.seriesMovel || [];

            if (dadosFixo.length === 0 && dadosMovel.length === 0) {
                console.warn("Nenhum registro de CO₂ acima de 1000 ppm encontrado em nenhum equipamento.");
                if (chart_alerta_co2) chart_alerta_co2.destroy();
                return;
            }

            // Une as datas e horas de leituras reais presentes no JSON
            const linhaDoTempo = [];
            dadosFixo.forEach(item => linhaDoTempo.push(`${item.dataleitura} ${item.horaleitura}`));
            dadosMovel.forEach(item => linhaDoTempo.push(`${item.dataleitura} ${item.horaleitura}`));

            // Remove duplicatas de tempo e ordena cronologicamente
            const timestampsUnicos = [...new Set(linhaDoTempo)].sort();

            categoriasX = timestampsUnicos.map(ts => {
                const [dataParte, horaParte] = ts.split(" ");
                const [ano, mes, dia] = dataParte.split("-");
                return `${dia}/${mes}/${ano} ${horaParte.substring(0, 5)}`;
            });

            // Mapeia os valores correspondentes de cada equipamento na linha do tempo global
            const valoresFixo = timestampsUnicos.map(ts => {
                const [d, h] = ts.split(" ");
                const ponto = dadosFixo.find(item => item.dataleitura === d && item.horaleitura === h);
                return ponto ? ponto.eco2 : null;
            });

            const valoresMovel = timestampsUnicos.map(ts => {
                const [d, h] = ts.split(" ");
                const ponto = dadosMovel.find(item => item.dataleitura === d && item.horaleitura === h);
                return ponto ? ponto.eco2 : null;
            });

            seriesGrafico = [
                { name: "CO₂ Fixo (>1000 ppm)", data: valoresFixo },
                { name: "CO₂ Móvel (>1000 ppm)", data: valoresMovel }
            ];

            cores = ["#0066CC", "#7C5CAE"];
        }

        /* =====================================================
           RENDERIZAÇÃO DO APEXCHARTS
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
                    borderRadius: 3,
                    columnWidth: "65%",
                    dataLabels: { position: "top" }
                }
            },
            dataLabels: { enabled: false },
            stroke: {
                show: true,
                width: 2,
                colors: ["transparent"]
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

        if (chart_alerta_co2) {
            chart_alerta_co2.destroy();
        }

        chart_alerta_co2 = new ApexCharts(el, options);
        chart_alerta_co2.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico de alertas de CO₂:", err);
    }
}

// Escuta de eventos globais
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoAlertaCO2(minData, maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoAlertaCO2(inicio, fim);
});