import { BASE_PTQAM } from "../config.js";

export async function carregarDatasLimite() {
    try {
        const res = await axios.get(BASE_PTQAM + "get_datas_limite.php");
        const { minData, maxData } = res.data;

        const inputInicio = document.getElementById("dataInicio");
        const inputFim = document.getElementById("dataFim");

        inputInicio.min = minData;
        inputInicio.max = maxData;
        inputFim.min = minData;
        inputFim.max = maxData;

        inputInicio.value = minData;
        inputFim.value = maxData;

        return { minData, maxData };

    } catch (err) {
        console.error("Erro ao carregar datas limite:", err);
        return null;
    }
}