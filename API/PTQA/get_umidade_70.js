
import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/"; // ajustar quando subir
let chart_umidade = null;

/* ======================================================
   Formatar data + hora (DD/MM HH:mm)
====================================================== */
function formatarDataHora(timestamp) {
    const [data, hora] = timestamp.split(" ");
    const [ano, mes, dia] = data.split("-");
    return `${dia}/${mes} ${hora.substring(0, 5)}`;
}

/* ======================================================
   Função principal do gráfico
====================================================== */
async function atualizarGraficoUmidade(inicio, fim) {
    try {
        
        const res = await axios.get(base + "get_umidade_70.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
       

        //const res = await axios.get(base + "get_umidade_70.json"); // remover no servidor
        const data = res.data;

        if (!data.series || data.series.length === 0) {
            console.warn("Sem dados.");
            return;
        }

        /* ======================================================
           1) Junta DATA + HORA e filtra por período
        ======================================================= */
        let filtrados = data.series
            .map(item => ({
                ...item,
                timestamp: item.dataleitura + " " + item.horaleitura
            }))
            .filter(item => item.dataleitura >= inicio && item.dataleitura <= fim);

        if (filtrados.length === 0) {
            console.warn("Sem dados no período filtrado.");
            return;
        }

        /* ======================================================
           2) Ordenar por timestamp real
        ======================================================= */
        filtrados.sort((a, b) => new Date(a.timestamp) - new Date(b.timestamp));

        /* ======================================================
           3) LIMITADOR de leituras (sample uniforme)
        ======================================================= */
        const input = document.getElementById("limiteLeituras").value.trim();
        const limite = input === "" ? 150 : parseInt(input);

        let final = [];

        if (limite >= filtrados.length) {
            final = filtrados;
        } else {
            const pontosIntermediarios = Math.max(limite - 2, 0);

            final.push(filtrados[0]); // início

            if (pontosIntermediarios > 0) {
                const step = filtrados.length / (pontosIntermediarios + 1);

                for (let i = 1; i <= pontosIntermediarios; i++) {
                    const index = Math.floor(i * step);
                    final.push(filtrados[index]);
                }
            }

            final.push(filtrados[filtrados.length - 1]); // fim
        }

        /* ======================================================
           4) Extrair dados para o gráfico
        ======================================================= */
        const datas = final.map(i => i.timestamp);
        const valores = final.map(i => i.umidade);
        const datasFormatadas = datas.map(formatarDataHora);

        /* ======================================================
           5) CONFIG DO GRÁFICO
        ======================================================= */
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
                name: "Umidade (%)",
                data: valores
            }],

            xaxis: {
                categories: datasFormatadas,
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    trim: true,
                    style: { fontSize: "11px" }
                }
            },

            dataLabels: { enabled: false },

            tooltip: {
                x: { formatter: (_, o) => datasFormatadas[o.dataPointIndex] },
                y: { formatter: v => `${v.toFixed(2)} %` }
            },

            stroke: {
                curve: "smooth",
                width: 3
            },

            colors: ["#0077CC"], // azul → visual top para umidade

            markers: {
                size: 3,
                colors: ["#005a99"],
                strokeColors: "#fff",
                strokeWidth: 1
            },

            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            }
        };

        /* ======================================================
           6) RENDERIZAÇÃO
        ======================================================= */
        const el = document.querySelector("#grafico-umidade");

        if (chart_umidade) chart_umidade.destroy();

        chart_umidade = new ApexCharts(el, options);
        chart_umidade.render();

    } catch (err) {
        console.error("Erro ao atualizar gráfico Umidade:", err);
    }
}

/* ======================================================
   Eventos
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoUmidade(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoUmidade(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});
