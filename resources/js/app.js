import './bootstrap';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

// Disponível nas views (ex.: dashboard com gráficos em @push('scripts'))
window.bootstrap = bootstrap;
window.Chart = Chart;

// Pares de datas (De / Até): o mínimo do "Até" acompanha o "De", para não se escolher um fim antes do início
document.querySelectorAll('.js-start-date').forEach((start) => {
    start.addEventListener('change', () => {
        const end = start.form?.querySelector('.js-end-date');
        if (end) {
            end.min = start.value;
        }
    });
});
