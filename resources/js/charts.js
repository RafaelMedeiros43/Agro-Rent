// Chart.js só é carregado nas páginas com gráficos (dashboard do admin).
// Fica num ficheiro à parte para não pesar nas outras páginas (ligações móveis lentas).
import Chart from 'chart.js/auto';

// Disponível para o script do gráfico na view (em @push('scripts'))
window.Chart = Chart;
