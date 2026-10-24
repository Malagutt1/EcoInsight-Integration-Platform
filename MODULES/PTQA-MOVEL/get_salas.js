import { BASE_PTQAM } from "../config.js";

document.addEventListener("DOMContentLoaded", () => {
    carregarLocalizacoes();
    configurarFiltro();

    if (lista) {
        carregarModalLocalizacoes();
    }
});

// =========================================================
// BUSCA AS SALAS DA API
// =========================================================
async function obterSalas() {
    const response = await axios.get( BASE_PTQAM + "get_salas.php" );
    return response.data;
}

// =========================================================
// CARREGA O SELECT
// =========================================================
async function carregarLocalizacoes() {
    const select = document.getElementById("localizacao");

    if (!select) {
        console.warn("Select #localizacao não encontrado.");
        return;
    }

    try {

        const dados = await obterSalas();

        select.innerHTML =
            `<option value="">Todas as salas</option>`;

        dados.blocos.forEach(bloco => {

            if (!bloco.salas || bloco.salas.length === 0)
                return;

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

        select.innerHTML =
            `<option value="">Erro ao carregar salas</option>`;
    }
}

// =========================================================
// FILTROS
// =========================================================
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
        localizacao:
            document.getElementById("localizacao")?.value || "",

        dataInicio:
            document.getElementById("dataInicio")?.value || "",

        dataFim:
            document.getElementById("dataFim")?.value || "",

        limite:
            document.getElementById("limiteLeituras")?.value || ""
    };

    console.log("Filtros aplicados:", filtros);

    buscarDados(filtros);
}

async function buscarDados(filtros) {
    try {

        console.log(
            "Simulando requisição com filtros:",
            filtros
        );

    } catch (error) {

        console.error(
            "Erro ao buscar dados:",
            error
        );
    }
}

// =========================================================
// MODAL
// =========================================================
const modal = document.getElementById("modalLocalizacao");
const abrirBtn = document.getElementById("abrirModal");
const fecharBtn = document.getElementById("fecharModal");
const lista = document.getElementById("listaSalas");
const hiddenInput = document.getElementById("localizacao");

// abrir / fechar modal
if (modal && abrirBtn && fecharBtn) {

    abrirBtn.addEventListener("click", () => {
        modal.classList.add("active");
    });

    fecharBtn.addEventListener("click", () => {
        modal.classList.remove("active");
    });

    modal.addEventListener("click", (e) => {

        if (e.target === modal) {
            modal.classList.remove("active");
        }

    });
}

// =========================================================
// CARREGA ITENS DA MODAL
// =========================================================
async function carregarModalLocalizacoes() {

    if (!lista) return;

    try {

        const dados = await obterSalas();

        lista.innerHTML = "";

        dados.blocos.forEach(bloco => {

            if (!bloco.salas ||
                bloco.salas.length === 0)
                return;

            const titulo =
                document.createElement("div");

            titulo.className = "modal-group";
            titulo.textContent = bloco.nome;

            lista.appendChild(titulo);

            bloco.salas.forEach(sala => {

                const item =
                    document.createElement("div");

                item.className = "modal-item";
                item.textContent =
                    sala.toUpperCase();

                item.addEventListener("click", () => {

                    if (hiddenInput) {
                        hiddenInput.value = sala;
                    }

                    if (abrirBtn) {
                        abrirBtn.textContent =
                            sala.toUpperCase();
                    }

                    modal.classList.remove("active");
                });

                lista.appendChild(item);
            });
        });

    } catch (err) {

        console.error(
            "Erro ao carregar salas da modal:",
            err
        );

        lista.innerHTML =
            "<div class='modal-item'>Erro ao carregar salas</div>";
    }
}