import { BASE_PTQAM } from "../config.js";

const base = BASE_PTQAM;

async function carregarEstatisticasGerais(inicio, fim) {
    try {
        const localizacao = document.getElementById("localizacao").value;

        // Chamada via GET (compatível com o seu PHP que aceita $_GET)
        const res = await axios.get(base + "get_estatisticas.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim,
                localizacao: localizacao
            }
        });

        const data = res.data;

        if (!data) {
            console.warn("Nenhuma estatística encontrada.");
            return;
        }

        // Atualização dos cards de Médias/Máximos
        document.getElementById("eco2-media-geral-value").textContent =
            data.media_eco2 !== null ? `${data.media_eco2} ppm` : "-- ppm";

        document.getElementById("eco2-max-value").textContent =
            data.max_eco2 !== null ? `${data.max_eco2} ppm` : "-- ppm";

        document.getElementById("tvoc-media-value").textContent =
            data.media_tvoc !== null ? `${data.media_tvoc} ppb` : "-- ppb";

        document.getElementById("umidade-media-value").textContent =
            data.media_umidade !== null ? `${data.media_umidade} %` : "-- %";

        document.getElementById("estat_temp_media").textContent =
            data.media_temp !== null ? `${data.media_temp} °C` : "-- °C";
            
        document.getElementById("dispositivos-ativos").textContent =
            data.total_dispositivos !== null && data.total_dispositivos !== undefined
                ? `${data.total_dispositivos} un`
                : "-- un";

    } catch (err) {
        console.error("Erro ao carregar estatísticas gerais:", err);
    }
}

// Escuta o evento customizado de datas carregadas
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    carregarEstatisticasGerais(minData, maxData);
});

// Evento de clique no botão filtrar
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    carregarEstatisticasGerais(inicio, fim);
});

// Evento para recarregar quando mudar a sala (localização)
document.getElementById("localizacao").addEventListener("change", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    carregarEstatisticasGerais(inicio, fim);
});