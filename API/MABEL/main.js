// Importação de outros arquivos para o <script type="module" src="/main.js"></script>
import { carregarDatasLimite } from "./get_data_limite.js";

async function iniciar() {
  const datas = await carregarDatasLimite();
  
  if (!datas) return;

  await import('./get_he.js');
  await import('./get_hi.js');
  await import('./get_te.js');
  await import('./get_ti.js');
  await import('./get_ninho.js');
  await import('./get_media.js');
  await import('./get_media_diaria_temp.js');
  await import('./get_media_mensal.js');
  await import('./get_temp_max_min_do_ninho.js');
  
  // dispara eventos pra cada gráfico
  document.dispatchEvent(new CustomEvent("datasCarregadas", { detail: datas }));
}

iniciar();