// Importação de outros arquivos para o <script type="module" src="/main.js"></script>
import { carregarDatasLimite } from "./get_data_limite.js";

async function iniciar() {
  const datas = await carregarDatasLimite();

  if (!datas) return;

  await import('./get_eco2.js');
  await import('./get_estatistica_temp.js');
  await import('./get_pressao_min.js');
  await import('./get_temperatura.js');
  await import('./get_tvoc_limite.js');
  await import('./get_umidade_70.js');
  await import('./get_aqi.js');
  await import('./get_co2_top5.js');
  await import('./get_eco2_alerta.js');
  await import('./get_pressao_limite.js');
  await import('./get_tvoc_aqi.js');
  await import('./get_filtro.js');
  
   
  // dispara eventos pra cada gráfico
  document.dispatchEvent(new CustomEvent("datasCarregadas", { detail: datas }));
}

iniciar();


/* 
eco2-media-geral-value
eco2-max-value
estat_temp_max
estat_temp_min
estat_temp_media
min_pressao
grafico-temperatura
grafico-tvoc
grafico-aqi
grafico-top5-co2
grafico-alerta-co2
grafico-pressao
grafico-tvoc-aqi
grafico-umidade
grafico-resumo
 */