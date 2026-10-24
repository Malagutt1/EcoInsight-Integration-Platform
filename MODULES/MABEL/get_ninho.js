import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
let chart_ninho = null;

// busca dados filtrados
async function atualizarGraficoNINHO(inicio, fim) {
    try {
        // 🔥 Pega o valor do input
        const limiteLeituras = document.getElementById("limiteLeituras").value || null;

        const params = { dataInicio: inicio, dataFim: fim };
        
        // Adiciona o limite apenas se foi preenchido
        if (limiteLeituras && limiteLeituras > 0) {
            params.limite = limiteLeituras;
        }

        const res = await axios.get(base + "get_ninho.php", { params });
        const data = res.data;

        if (!data.series || data.series.length === 0) {
            console.warn("Sem dados para o intervalo selecionado.");
            return;
        }

        // 🔥 Formata data e hora corretamente
        const datasFormatadasFiltradas = data.series.map((item) => {
            let dataFormatada = item.dataInclusao;
            if (dataFormatada.includes("-")) {
                const [ano, mes, dia] = dataFormatada.split("-");
                dataFormatada = `${dia}/${mes}/${ano}`;
            }
            
            let horaFormatada = "00:00";
            if (item.horaInclusao) {
                const hora = item.horaInclusao.split(":");
                horaFormatada = `${hora[0]}:${hora[1]}`;
            }
            
            return `${dataFormatada} ${horaFormatada}`;
        });

        const valoresFiltrados = data.series.map(item => item.ninho);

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
                name: "Temperatura do Ninho",
                data: valoresFiltrados
            }],
            xaxis: {
                categories: datasFormatadasFiltradas,
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    show: true,
                    hideOverlappingLabels: true,
                    trim: true,
                    maxHeight: 80,
                    style: { fontSize: "11px" },
                },
            },
            dataLabels: {
                enabled: false
            },
            tooltip: {
                x: { formatter: (_, opts) => datasFormatadasFiltradas[opts.dataPointIndex] },
                y: { formatter: (val) => `${val.toFixed(2)} °C` },
            },
            stroke: { curve: "smooth", width: 3 },
            colors: ["#FF8F00"],
            markers: {
                size: 3,
                colors: ["#b76f03ff"],
                strokeColors: "#fff",
                strokeWidth: 1,
            },
            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 },
            },
        };

        // 🔥 Destroi gráfico antigo se existir
        const el = document.querySelector("#grafico-ninho");
        if (chart_ninho) {
            chart_ninho.destroy();
            chart_ninho = null;
        }

        chart_ninho = new ApexCharts(el, options);
        chart_ninho.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico:", err);
    }
}

/*  
   🔥 ESCUTA O EVENTO GLOBAL MANDADO PELO main.js
*/
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarGraficoNINHO(minData, maxData);
});

// botão de filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarGraficoNINHO(inicio, fim);
});