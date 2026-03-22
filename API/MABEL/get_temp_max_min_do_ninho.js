import { BASE_MABEL } from "../config.js";
const base = BASE_MABEL;
//const base = "../../JSON/"; // remover depois

// Atualizar valores do ninho no DOM
async function atualizarNinho(inicio, fim) {
    try {

        const res = await axios.get(base + "get_media.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });

        //const res = await axios.get(base + "get_media.json"); // JSON fake
        const data = res.data;

        if (!data || !data.ninho) {
            console.warn("Nenhum dado de ninho encontrado.");
            return;
        }

        // Valores
        const max = data.ninho.temp_maxima_ninho;
        const min = data.ninho.temp_minima_ninho;

        // Atualização DOM (apenas isso)
        document.getElementById("temp-max-value").textContent = `${max} °C`;
        document.getElementById("temp-min-value").textContent = `${min} °C`;

    } catch (err) {
        console.error("Erro ao carregar dados do ninho:", err);
    }
}

// Evento do main.js
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    atualizarNinho(minData, maxData);
});

// Botão de Filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    atualizarNinho(inicio, fim);
});
    