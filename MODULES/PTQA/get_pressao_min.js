import { BASE_PTQA } from "../config.js";
const base = BASE_PTQA;

// Atualizar valores de pressão no DOM
async function carregarPressaoMin(inicio, fim) {
    try {

        const tipo =
            document.getElementById("tipoEquipamento").value;

        const res = await axios.get(
            base + "get_pressao_min.php",
            {
                params: {
                    dataInicio: inicio,
                    dataFim: fim,
                    tipo: tipo
                }
            }
        );

        const data = res.data;

        if (!data || data.pressao_min === undefined) {
            console.warn("Nenhum pressao_min encontrado no JSON.");
            return;
        }

        const pressaoMin = data.pressao_min;

        document.getElementById("min_pressao").textContent =
            pressaoMin !== null
                ? `${pressaoMin} hPa`
                : "-- hPa";

    } catch (err) {

        console.error(
            "Erro ao carregar pressão mínima:",
            err
        );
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
    const tipo = document.getElementById("tipoEquipamento").value;
    carregarPressaoMin(inicio, fim);
});
