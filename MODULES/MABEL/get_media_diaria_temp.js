import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
//const base = "../../JSON/"; // apagar depois e voltar o de cima
let chart_medias = null;

// Função para calcular diferença em dias
function calcularDiferencaEmDias(dataInicio, dataFim) {
    const inicio = new Date(dataInicio);
    const fim = new Date(dataFim);
    const diffTime = Math.abs(fim - inicio);
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
}

async function atualizarGraficoMedias(inicio, fim) {
    try {
        
        const res = await axios.get(base + "get_media_diaria_temp.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
       

        //const res = await axios.get(base + "get_media_diaria_temp.json"); // fake
        const data = res.data;

        if (!data.medias_diarias || data.medias_diarias.length === 0) {
            console.warn("Sem dados para o período selecionado.");
            return;
        }

        const filtrados = data.medias_diarias.filter(item => {
            return item.data >= inicio && item.data <= fim;
        });

        if (filtrados.length === 0) {
            console.warn("Nenhum dado dentro do intervalo.");
            return;
        }

        // --- Lógica para reduzir pontos se o intervalo for longo ---
        const diffDias = calcularDiferencaEmDias(inicio, fim);
        // Intervalo de 5 dias se o período for maior que 60 dias, senão 1 dia
        let intervalo = diffDias > 60 ? 5 : 1;

        const dadosFiltrados = [];
        let dataAnterior = null;

        filtrados.forEach((item) => {
            const dataAtual = new Date(item.data);
            if (!dataAnterior) {
                // Adiciona o primeiro ponto
                dadosFiltrados.push(item);
                dataAnterior = dataAtual;
            } else {
                // Diferença em dias entre o ponto atual e o último ponto adicionado
                const diff = Math.floor((dataAtual - dataAnterior) / (1000 * 60 * 60 * 24));
                if (diff >= intervalo) {
                    dadosFiltrados.push(item);
                    dataAnterior = dataAtual;
                }
            }
        });

        // --- Extrair e formatar dados FINAIS (após a filtragem de pontos) ---
        const tiFinal = dadosFiltrados.map(i => i.media_ti);
        const teFinal = dadosFiltrados.map(i => i.media_te);

        // Formata as datas finais para o eixo X
        const datasFinalFormatadas = dadosFiltrados.map((item) => {
            const d = item.data;
            if (!d.includes("-")) return d; // Garante que a data está no formato esperado
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}/${ano}`;
        });

        // opções do grafico type bar
        const options = {
            chart: {
                type: "bar",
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
                        zoom: false,
                    }
                }
            },
            series: [
                {
                    name: "Temperatura Interna (TI)",
                    data: tiFinal // Usando dados finais filtrados
                },
                {
                    name: "Temperatura Externa (TE)",
                    data: teFinal // Usando dados finais filtrados
                }
            ],
            xaxis: {
                categories: datasFinalFormatadas, // Usando datas finais formatadas
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    show: true,
                    hideOverlappingLabels: true,
                    trim: true,
                    style: { fontSize: "11px" }
                }
            },
            dataLabels: {
                enabled: false
            },
            tooltip: {
                x: { formatter: (_, opts) => datasFinalFormatadas[opts.dataPointIndex] },
                y: { formatter: (val) => `${val.toFixed(2)} °C` }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: "50%",
                }
            },
            colors: ["#009F54", "#FFC107"], // verde HOME + amarelo MABEL
            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            }
        };

        // destruir gráfico antigo
        const el = document.querySelector("#grafico-medias");
        if (chart_medias) {
            chart_medias.destroy();
            chart_medias = null;
        }

        chart_medias = new ApexCharts(el, options);
        chart_medias.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}

// evento global
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoMedias(minData, maxData);
});

// botão de filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoMedias(inicio, fim);
});