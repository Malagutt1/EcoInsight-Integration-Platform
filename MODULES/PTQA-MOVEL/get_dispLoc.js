import { BASE_PTQAM } from "../config.js";
const base = BASE_PTQAM;

async function atualizarDispositivosPorLocal(inicio, fim) {
    try {
        const res = await axios.get(base + "get_dispLoc.php", {
            params: {
                dataInicio: inicio,
                dataFim: fim
            }
        });

        const container = document.querySelector("#grafico-localizacao");
        if (!container) {
            console.error("Elemento #lista-dispositivos-local não encontrado no DOM.");
            return;
        }

        container.innerHTML = "";

        const locais = res.data.locais || [];

        if (locais.length === 0) {
            container.innerHTML = `<div class="text-center text-muted p-3">Nenhum registro do dispositivo móvel neste período.</div>`;
            return;
        }

        locais.forEach(item => {
            const linhaHTML = `
                <div class="local-item" 
                     style="display: flex !important; align-items: center !important; justify-content: space-between !important; 
                            padding: 1rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; 
                            background: rgba(124, 92, 174, 0.05) !important; border-left: 4px solid #654892 !important; 
                            border-radius: 6px !important; width: 100% !important; box-sizing: border-box !important;">
                    
                    <div style="display: flex !important; align-items: center !important; min-width: 0 !important; flex: 1 !important;">
                        <span style="color: #7C5CAE; margin-right: 12px; font-size: 1.2rem; flex-shrink: 0 !important;">
                            <i class="fas fa-map-marker-alt"></i>
                        </span>
                        <span class="fw-semibold text-dark" style="font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${item.sala}
                        </span>
                    </div>
                    
                    <div style="flex-shrink: 0 !important; margin-left: 10px !important;">
                        <span style="background-color: #654892; color: #fff; font-size: 0.8rem; font-weight: 600; 
                                     padding: 5px 12px; border-radius: 20px; display: inline-block !important; white-space: nowrap !important;">
                            ${item.total} leituras
                        </span>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML("beforeend", linhaHTML);
        });

    } catch (err) {
        console.error("Erro ao carregar dispositivos por localização:", err);
    }
}

/* ======================================================
    ESCUTADORES DE EVENTOS
====================================================== */

document.addEventListener("datasCarregadas", (e) => {
    const { minData, maxData } = e.detail || {};
    if (minData && maxData) atualizarDispositivosPorLocal(minData, maxData);
});

const btnFiltrar = document.getElementById("filtrar");
if (btnFiltrar) {
    btnFiltrar.addEventListener("click", () => {
        const inicio = document.getElementById("dataInicio").value;
        const fim = document.getElementById("dataFim").value;
        atualizarDispositivosPorLocal(inicio, fim);
    });
}