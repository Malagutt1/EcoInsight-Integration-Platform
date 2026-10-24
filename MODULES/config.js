// ========================================
// 🌐 Base fixa no domínio (Ignora pastas do Front)
// ========================================
function getBasePath() {
    // Retorna apenas "https://dominio.com.br"
    return window.location.origin;
    /* return window.location.origin + "/oi3-PTQA"; */
}

export const BASE_URL = getBasePath();

// Agora as rotas vão apontar direto para a raiz
export const BASE_PTQA = `${BASE_URL}/api/ptqa/`;
export const BASE_PTQAM = `${BASE_URL}/api/ptqa-movel/`;
export const BASE_MABEL = `${BASE_URL}/api/mabel/`;

// ========================================
// 🐞 DEBUG
// ========================================
(function debugConfig() {
    const params = new URLSearchParams(window.location.search);
    const DEBUG = params.get("debug") === "true";

    if (DEBUG) {
        console.group("⚙️ API CONFIG DEBUG");
        console.table({
            "URL Navegador": window.location.href,
            "Base Detectada": BASE_URL,
            "Caminho PTQA": BASE_PTQA,
            "Caminho MABEL": BASE_MABEL
        });
        console.groupEnd();
    }
})();