document.addEventListener("DOMContentLoaded", () => {
    carregarLocalizacoes();
    configurarFiltro();
});

async function carregarLocalizacoes() {
    const select = document.getElementById("localizacao");

    if (!select) {
        console.warn("Select #localizacao não encontrado.");
        return;
    }

    try {
        // Busca o JSON na pasta onde ele está guardado junto ao JS
        const response = await axios.get("ASSETS/JS/localizacaoESP.json");
        /* const response = await axios.get("api/localizacaoESP.php"); */
        const dados = response.data;

        // Reset
        select.innerHTML = `<option value="">Todas as salas</option>`;

        dados.blocos.forEach(bloco => {
            if (!bloco.salas || bloco.salas.length === 0) return;

            const optgroup = document.createElement("optgroup");
            optgroup.label = bloco.nome;

            bloco.salas.forEach(sala => {
                const option = document.createElement("option");
                option.value = sala;
                option.textContent = sala.toUpperCase();
                optgroup.appendChild(option);
            });

            select.appendChild(optgroup);
        });

    } catch (error) {
        console.error("Erro ao carregar localizações:", error);
        // feedback visual (importante)
        select.innerHTML = `<option value="">Erro ao carregar salas</option>`;
    }
}

function configurarFiltro() {
    const botao = document.getElementById("filtrar");

    if (!botao) {
        console.warn("Botão #filtrar não encontrado.");
        return;
    }

    botao.addEventListener("click", aplicarFiltros);
}

function aplicarFiltros() {
    const filtros = {
        localizacao: document.getElementById("localizacao")?.value || "",
        dataInicio: document.getElementById("dataInicio")?.value || "",
        dataFim: document.getElementById("dataFim")?.value || "",
        limite: document.getElementById("limiteLeituras")?.value || ""
    };

    console.log("Filtros aplicados:", filtros);
    buscarDados(filtros);
}

async function buscarDados(filtros) {
    try {
        console.log("Simulando requisição com filtros:", filtros);
    } catch (error) {
        console.error("Erro ao buscar dados:", error);
    }
}

// =========================================================================
// SEÇÃO DA MODAL
// Blindada com condicionais (if) para não quebrar em páginas que não a utilizam
// =========================================================================
const modal = document.getElementById("modalLocalizacao");
const abrirBtn = document.getElementById("abrirModal");
const fecharBtn = document.getElementById("fecharModal");
const lista = document.getElementById("listaSalas");
const hiddenInput = document.getElementById("localizacao");

// Só adiciona os eventos da modal se os elementos existirem na página atual
if (modal && abrirBtn && fecharBtn) {
    // abrir
    abrirBtn.addEventListener("click", () => {
        modal.classList.add("active");
    });

    // fechar
    fecharBtn.addEventListener("click", () => {
        modal.classList.remove("active");
    });

    // fechar clicando fora
    modal.addEventListener("click", (e) => {
        if (e.target === modal) {
            modal.classList.remove("active");
        }
    });
}

// carregar dados da modal
async function carregarModalLocalizacoes() {
    // Se a lista da modal não existir na página, para a execução aqui em silêncio
    if (!lista) return;

    try {
        const response = await axios.get("ASSETS/JS/localizacaoESP.json");
        const dados = response.data;

        lista.innerHTML = "";

        dados.blocos.forEach(bloco => {
            if (!bloco.salas.length) return;

            const titulo = document.createElement("div");
            titulo.className = "modal-group";
            titulo.textContent = bloco.nome;
            lista.appendChild(titulo);

            bloco.salas.forEach(sala => {
                const item = document.createElement("div");
                item.className = "modal-item";
                item.textContent = sala.toUpperCase();

                item.addEventListener("click", () => {
                    if (hiddenInput) hiddenInput.value = sala;
                    if (abrirBtn) abrirBtn.textContent = sala.toUpperCase();
                    modal.classList.remove("active");
                });

                lista.appendChild(item);
            });
        });

    } catch (err) {
        lista.innerHTML = "Erro ao carregar salas";
        console.error(err);
    }
}

// Só inicia a busca da modal se o elemento de lista dela estiver na tela
if (lista) {
    carregarModalLocalizacoes();
}