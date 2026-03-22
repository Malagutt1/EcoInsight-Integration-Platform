import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;
//const base = "../../JSON/"; // remover depois

// Atualizar valores de pressão no DOM
async function carregarPressaoMin(inicio, fim) {
    try {
        
        const res = await axios.get(base + "get_pressao_min.php", {
            params: { dataInicio: inicio, dataFim: fim }
        });
       

        //const res = await axios.get(base + "get_pressao_min.json"); // JSON fake para testes
        const data = res.data;

        console.log("Resposta pressão:", data);

        if (!data || data.pressao_min === undefined) {
            console.warn("Nenhum pressao_min encontrado no JSON.");
            return;
        }

        const pressaoMin = data.pressao_min;

        // Atualiza DOM
        document.getElementById("min_pressao").textContent =
            pressaoMin !== null && pressaoMin !== undefined
                ? `${pressaoMin} hPa`
                : "-- hPa";

    } catch (err) {
        console.error("Erro ao carregar pressão mínima:", err);
    }
}

// Evento disparado pelo main.js
document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail;
    carregarPressaoMin(minData, maxData);
});

// Botão Filtro
document.getElementById("filtrar").addEventListener("click", () => {
    const inicio = document.getElementById("dataInicio").value;
    const fim = document.getElementById("dataFim").value;
    carregarPressaoMin(inicio, fim);
});
