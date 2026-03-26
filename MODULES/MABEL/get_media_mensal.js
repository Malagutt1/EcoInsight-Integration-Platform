import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
//const base = "../../JSON/"; // remover depois
let chart_medias_mensais = null;

async function atualizarGraficoMediasMensais(inicio, fim) {
    try {

        const res = await axios.get(base + "get_media_mensal.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });

        //const res = await axios.get(base + "get_media_mensal.json"); // JSON fake
        const data = res.data;

        if (!data.medias_mensais || data.medias_mensais.length === 0) {
            console.warn("Sem dados para o período.");
            return;
        }

        // 1. Filtra os dados brutos pelo intervalo de datas (YYYY-MM-DD)
        const dadosParaGrafico = data.medias_mensais.filter(item => {
            return item.data >= inicio && item.data <= fim;
        });

        if (dadosParaGrafico.length === 0) {
            console.warn("Nenhum dado dentro do intervalo.");
            return;
        }

        // 🚨 REMOVIDA A LÓGICA DE ESPAÇAMENTO DE PONTOS POR DIAS (diffDias, intervalo, dadosFiltrados),
        // POIS É INCOMPATÍVEL COM DADOS DE MÉDIA MENSAL.

        // 2. Separa os dados e formata as datas usando DADOS FILTRADOS POR DATA (dadosParaGrafico)
        const datas = dadosParaGrafico.map(item => item.data);
        const datasFormatadas = datas.map((d) => {
            if (!d.includes("-")) return d;
            const [ano, mes, dia] = d.split("-");
            return `${dia}/${mes}/${ano}`;
        });

        const ti = dadosParaGrafico.map(i => i.media_ti);
        const te = dadosParaGrafico.map(i => i.media_te);
        const hi = dadosParaGrafico.map(i => i.media_hi);
        const he = dadosParaGrafico.map(i => i.media_he);

        // 3. Configuração do Gráfico
        const options = {
            chart: {
                type: "bar",
                height: 400,
                stacked: false,
                background: "transparent",
                toolbar: {
                    show: true,
                    tools: {
                        download: false,
                        selection: false,
                        zoomin: true,
                        zoomout: true,
                        reset: true,
                        zoom: false,
                        pan: false
                    }
                }
            },

            series: [
                { name: "TI média", data: ti },
                { name: "TE média", data: te },
                { name: "HI média", data: hi },
                { name: "HE média", data: he }
            ],

            colors: [
                "#009F54",
                "#FFC107",
                "#11A3CF",
                "#B76F03"
            ],

            stroke: {
                curve: "smooth",
                width: 3
            },
            dataLabels: {
                enabled: false
            },
            plotOptions: {
                bar: {
                    borderRadiusApplication: 'end', // Aplica o arredondamento no topo (fim da barra)
                    borderRadius: 3, // O raio em pixels
                    columnWidth: '70%' // Largura da coluna em 70%
                }
            },
            xaxis: {
                categories: datasFormatadas,
                tickAmount: undefined,
                tickPlacement: 'on',
                labels: {
                    rotate: -45,
                    rotateAlways: true, // 💡 NOVO! Força a rotação mesmo que o espaço seja limitado
                    hideOverlappingLabels: false,
                    style: { fontSize: "11px" }
                }
            },

            tooltip: {
                x: { formatter: (_, opts) => datasFormatadas[opts.dataPointIndex] },
                y: { formatter: (val) => `${val.toFixed(2)}` }
            },

            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            },

            legend: {
                position: "bottom",
                fontSize: "13px"
            }
        };

        const el = document.querySelector("#grafico-medias-mensais");

        // Destroi e renderiza
        if (chart_medias_mensais) {
            chart_medias_mensais.destroy();
            chart_medias_mensais = null;
        }

        chart_medias_mensais = new ApexCharts(el, options);
        chart_medias_mensais.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}


document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoMediasMensais(minData, maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoMediasMensais(inicio, fim);
});