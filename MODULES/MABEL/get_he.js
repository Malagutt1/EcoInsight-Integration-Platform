import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
//const base = "../../JSON/"; // apagar essa linha e descomentar linha 4
let chart_he = null; // Variável para o gráfico de HE

// Função para calcular a diferença em dias
function calcularDiferencaEmDias(dataInicio, dataFim) {
    const inicio = new Date(dataInicio);
    const fim = new Date(dataFim);
    const diffTime = Math.abs(fim - inicio);
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24)); // Converte para dias
}

// busca dados filtrados
async function atualizarGraficoHE(inicio, fim) {
    try {
        const res = await axios.get(base + "get_he.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });

        //const res = await axios.get(base + "get_he.json");
        const data = res.data; // apagar linha 17 e 18 quando voltar para servidor

        //  Agora o JSON vem em data.series
        if (!data.series || data.series.length === 0) {
            console.warn("Sem dados para o intervalo selecionado.");
            return;
        }

        // 🔥 Filtra manualmente pelo intervalo
        const filtrados = data.series.filter(item => {
            return item.dataInclusao >= inicio && item.dataInclusao <= fim;
        });

        if (filtrados.length === 0) {
            console.warn("Sem dados para o intervalo selecionado.");
            return;
        }

        // Calcula o número de dias entre a data de início e a data de fim
        const diffDias = calcularDiferencaEmDias(inicio, fim);

        // Se o intervalo for menor ou igual a 60 dias, mostra 1 ponto por dia
        let intervalo = 1;
        if (diffDias > 60) {
            intervalo = 5; // Se o intervalo for maior que 60 dias, mostra 1 ponto a cada 5 dias
        }

        // Filtra os dados conforme o intervalo (Downsampling)
        const dadosFiltrados = [];
        let dataAnterior = null;

        filtrados.forEach((item, index) => {
            const dataAtual = new Date(item.dataInclusao);
            if (!dataAnterior) {
                dadosFiltrados.push(item); // Adiciona o primeiro ponto de dados
                dataAnterior = dataAtual;
            } else {
                const diffDias = Math.floor((dataAtual - dataAnterior) / (1000 * 60 * 60 * 24)); // Diferença em dias
                if (diffDias >= intervalo) {
                    dadosFiltrados.push(item);
                    dataAnterior = dataAtual;
                }
            }
        });

        // Filtra as datas e valores dos dados filtrados
        const datasFiltradas = dadosFiltrados.map(item => item.dataInclusao);
        
        // 🚨 CORREÇÃO APLICADA AQUI!
        const valoresFiltrados = dadosFiltrados.map(item => item.he);

        // Converte datas filtradas para o formato dd/mm/yyyy
        const datasFormatadasFiltradas = datasFiltradas.map((d) => {
            if (!d.includes("-")) return d;
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}/${ano}`;
        });

        const options = {
            chart: {
                type: "area",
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
            series: [{
                name: "Umidade Externa",
                data: valoresFiltrados // Usa dados filtrados
            }],
            xaxis: {
                categories: datasFormatadasFiltradas, // Usa datas filtradas
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    show: true,
                    hideOverlappingLabels: true,
                    trim: true,
                    maxHeight: 60,
                    style: { fontSize: "11px" },
                },
            },
            dataLabels: {
                enabled: false
            },
            tooltip: {
                x: { formatter: (_, opts) => datasFormatadasFiltradas[opts.dataPointIndex] },
                y: { formatter: (val) => `${val.toFixed(2)} %` }, // Formato em porcentagem
            },
            stroke: { curve: "smooth", width: 3 },
            // 🎨 CORRIGIDO: Usando o azul padrão do seu stylemabel.css
            colors: ["#FF8F00"], // COR: mabel-dark
            markers: {
                size: 3,
                colors: ["#b76f03ff"], // Cor escura para o marcador
                strokeColors: "#fff",
                strokeWidth: 1,
            },
            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 },
            },
        };

        // 🔥 Destroi gráfico antigo se existir
        const el = document.querySelector("#grafico-he");
        if (chart_he) {
            chart_he.destroy();
            chart_he = null;
        }

        chart_he = new ApexCharts(el, options);
        chart_he.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}

/*  
   🔥 ESCUTA O EVENTO GLOBAL MANDADO PELO main.js
   e só então carrega o gráfico
*/
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoHE(minData, maxData);
});

// botão de filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoHE(inicio, fim);
});