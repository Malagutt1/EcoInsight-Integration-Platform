import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/";
let chart_temp = null;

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
async function atualizarGraficoTemperatura(inicio, fim) {
    try {
        const res = await axios.get(base + "get_temperatura.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });


        //const res = await axios.get(base + "get_temperatura.json"); // JSON fake
        const data = res.data;

        if (!data.series || data.series.length === 0) {
            console.warn("Sem dados.");
            return;
        }

        /* ======================================================
           1) Juntar DATA + HORA e filtrar por período
        ====================================================== */
        let filtrados = data.series
            .map(item => ({
                ...item,
                timestamp: item.dataleitura + " " + item.horaleitura
            }))
            .filter(item => item.dataleitura >= inicio && item.dataleitura <= fim);

        if (filtrados.length === 0) {
            console.warn("Sem dados no período.");
            return;
        }

        /* ======================================================
           2) Ordenar por data + hora real
        ====================================================== */
        filtrados.sort((a, b) => new Date(a.timestamp) - new Date(b.timestamp));

        /* ======================================================
        3) LIMITAR QTDE DE LEITURAS (sample uniforme)
        ====================================================== */
        const valorCampo = document.getElementById("limiteLeituras").value.trim();

        // Se o usuário NÃO digitar nada → usa 150 por padrão
        const limite = valorCampo === "" ? 150 : parseInt(valorCampo);

        // Declarar variável final
        let final = [];

        // Caso o limite seja maior que a lista → usa tudo
        if (limite >= filtrados.length) {

            final = filtrados;

        } else {

            // Garante que o limite mínimo válido seja 2 (início e fim)
            const pontosIntermediarios = Math.max(limite - 2, 0);

            // Sempre inclui o primeiro item
            final.push(filtrados[0]);

            if (pontosIntermediarios > 0) {

                const step = filtrados.length / (pontosIntermediarios + 1);

                // Pega pontos intermediários distribuídos
                for (let i = 1; i <= pontosIntermediarios; i++) {
                    const index = Math.floor(i * step);
                    final.push(filtrados[index]);
                }
            }

            // Sempre inclui o último item
            final.push(filtrados[filtrados.length - 1]);
        }



        /* ======================================================
           4) Datas e valores para o gráfico
        ====================================================== */
        const datas = final.map(i => i.timestamp);
        const valores = final.map(i => i.temperatura);
        const datasFormatadas = datas.map(formatarDataHora);

        /* ======================================================
           5) Configuração do gráfico
        ====================================================== */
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
                name: "Temperatura (°C)",
                data: valores
            }],
            xaxis: {
                categories: datasFormatadas,
                tickAmount: 10,
                labels: {
                    rotate: -45,
                    trim: true,
                    maxHeight: 60,
                    style: { fontSize: "11px" }
                }
            },
            dataLabels: { enabled: false },
            tooltip: {
                x: { formatter: (_, o) => datasFormatadas[o.dataPointIndex] },
                y: { formatter: v => `${v.toFixed(2)} °C` }
            },
            stroke: { curve: "smooth", width: 3 },
            colors: ["#FF8F00"],
            markers: {
                size: 3,
                colors: ["#b76f03ff"],
                strokeColors: "#fff",
                strokeWidth: 1
            },
            grid: {
                borderColor: "#eee",
                row: { colors: ["#fafafa", "transparent"], opacity: 0.5 }
            }
        };

        /* ======================================================
           6) Renderizar gráfico
        ====================================================== */
        const el = document.querySelector("#grafico-temperatura");

        if (chart_temp) chart_temp.destroy();

        chart_temp = new ApexCharts(el, options);
        chart_temp.render();

    } catch (err) {
        console.error("Erro:", err);
    }
}

/* ======================================================
   Eventos
====================================================== */
document.addEventListener("datasCarregadas", (e) => {
    atualizarGraficoTemperatura(e.detail.minData, e.detail.maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    atualizarGraficoTemperatura(
        document.getElementById("dataInicio").value,
        document.getElementById("dataFim").value
    );
});
