import { BASE_PTQAM } from "../config.js";
const base = BASE_PTQAM;

async function atualizarRankingCO2(inicio, fim) {
    try {
        const res = await axios.get(base + "get_top5-co2.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim
            }
        });

        const container = document.querySelector("#grafico-top5-co2");
        if (!container) {
            console.error("Elemento #grafico-top5-co2 não encontrado no DOM.");
            return;
        }

        // Limpa o container antes de renderizar
        container.innerHTML = "";

        const ranking = res.data.ranking || [];

        if (ranking.length === 0) {
            container.innerHTML = `<div class="text-center text-muted p-3">Nenhum dado registrado no período para gerar o ranking.</div>`;
            return;
        }

        // Gera as linhas do Ranking blindadas contra quebras de CSS
        ranking.forEach(item => {
            const linhaHTML = `
                <div class="ranking-item" 
                     style="display: flex !important; align-items: center !important; justify-content: space-between !important; 
                            padding: 1rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; 
                            background: rgba(124, 92, 174, 0.08) !important; border-left: 4px solid #7C5CAE !important; 
                            border-radius: 6px !important; width: 100% !important; box-sizing: border-box !important;">
                    
                    <div style="display: flex !important; align-items: center !important; min-width: 0 !important; flex: 1 !important;">
                        <span class="fw-bold" style="color: #654892; font-size: 1.1rem; min-width: 35px; flex-shrink: 0 !important;">
                            ${item.posicao}º
                        </span>
                        <span class="fw-semibold text-dark" style="font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${item.sala}
                        </span>
                    </div>
                    
                    <div style="flex-shrink: 0 !important; margin-left: 10px !important;">
                        <span style="background-color: #7C5CAE; color: #fff; font-size: 0.85rem; font-weight: 600; 
                                     padding: 6px 14px; border-radius: 4px; display: inline-block !important; white-space: nowrap !important;">
                            ${item.co2_medio} ppm
                        </span>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML("beforeend", linhaHTML);
        });

    } catch (err) {
        console.error("Erro ao carregar o Top 5 CO₂:", err);
    }
}

/* ======================================================
    ESCUTADORES DE EVENTOS
====================================================== */

document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarRankingCO2(minData, maxData);
});

const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarRankingCO2(inicio, fim);
    });
}