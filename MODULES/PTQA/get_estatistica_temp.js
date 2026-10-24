import { BASE_PTQA } from "../config.js";

const base = BASE_PTQA;

async function carregarEstatisticasTemperatura(inicio, fim) {
    try {
        const tipo = document.getElementById("tipoEquipamento").value;
        
        const res = await axios.get(base + "get_temperatura.php", {
            params: { 
                dataInicio: inicio, 
                dataFim: fim,
                tipo: tipo
            }
        });
       
        const data = res.data;

        if (!data || !data.estatisticas) {
            console.warn("Nenhuma estatística encontrada.");
            return;
        }

        const est = data.estatisticas;

        document.getElementById("estat_temp_media").textContent =
            est.temp_media !== null && est.temp_media !== undefined
                ? `${est.temp_media.toFixed(2)} °C`
                : "-- °C";

        document.getElementById("estat_temp_max").textContent =
            est.temp_max !== null && est.temp_max !== undefined
                ? `${est.temp_max.toFixed(2)} °C`
                : "-- °C";

        document.getElementById("estat_temp_min").textContent =
            est.temp_min !== null && est.temp_min !== undefined
                ? `${est.temp_min.toFixed(2)} °C`
                : "-- °C";

    } catch (err) {
        console.error("Erro ao carregar estatísticas de temperatura:", err);
    }
}

document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    carregarEstatisticasTemperatura(minData, maxData);
});

document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    carregarEstatisticasTemperatura(inicio, fim);
});