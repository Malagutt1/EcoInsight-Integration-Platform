// Importação de outros arquivos para o <script type="module" src="/main.js"></script>
import { carregarDatasLimite } from "./get_data_limite.js";

import "./get_salas.js";

async function iniciar() {
  const datas = await carregarDatasLimite();

  if (!datas) return;

  await import('./get_estatisticas.js');
  await import('./get_temperatura.js');
  await import('./get_tvoc.js');
  await import('./get_umidade.js');
  await import('./get_top5-co2.js');
  await import('./get_aqi.js');
  await import('./get_co2.js');
  await import('./get_dispLoc.js');
  await import('./get_tvoc_aqi.js');
  //Adicionar mais arquivos
   
  // dispara eventos pra cada gráfico
  document.dispatchEvent(new CustomEvent("datasCarregadas", { detail: datas }));
}

iniciar();