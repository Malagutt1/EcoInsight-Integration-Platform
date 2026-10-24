import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;

// Atualizar valores
async function atualizarDados(inicio, fim) {
    try {
        const tipo = document.getElementById("tipoEquipamento").value;

        const res = await axios.get(base + "get_eco2.php", {
            params: { 
                dataInicio: inicio, 
                dataFim: fim,
                tipo: tipo
            }
        });

        const data = res.data;

        if (!data || !data.series) {
            console.warn("Nenhuma série encontrada no JSON.");
            return;
        }

        // Extrai os valores
        const eco2Media = data.series.eco2_media_geral;
        const eco2Max = data.series.eco2_max;

        // Atualiza DOM
        document.getElementById("eco2-media-geral-value").textContent =
            eco2Media !== null && eco2Media !== undefined ? `${eco2Media} ppm` : "-- ppm";

        document.getElementById("eco2-max-value").textContent =
            eco2Max !== null && eco2Max !== undefined ? `${eco2Max} ppm` : "-- ppm";

    } catch (err) {
        console.error("Erro ao carregar dados do ninho:", err);
    }
}

// Evento disparado pelo main.js
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarDados(minData, maxData);
});

// Botão de Filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarDados(inicio, fim);
});