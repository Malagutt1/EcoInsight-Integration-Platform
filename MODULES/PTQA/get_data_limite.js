import { BASE_PTQA } from "../config.js";
export async function carregarDatasLimite() {
    try {
        const res = await axios.get(BASE_PTQA + "get_datas_limite.php");
        const { minData, maxData } = res.data;
        
/*         // 🔥 JSON falso simulando resposta do backend
        const fakeResponse = { minData: "2025-02-17", maxData: "2025-08-07" };

        //const { minData, maxData } = res.data;
        const { minData, maxData } = fakeResponse; */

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
