import './bootstrap';
import * as bootstrap from 'bootstrap';

// Disponível nas views (ex.: modais e menus do Bootstrap)
// O Chart.js está em resources/js/charts.js e só é carregado no dashboard
window.bootstrap = bootstrap;

// Pares de datas (De / Até): o mínimo do "Até" acompanha o "De", para não se escolher um fim antes do início
document.querySelectorAll('.js-start-date').forEach((start) => {
    start.addEventListener('change', () => {
        const end = start.form?.querySelector('.js-end-date');
        if (end) {
            end.min = start.value;
        }
    });
});

// Campos que submetem o formulário sozinhos ao mudar (ex.: "Ordenar por" no catálogo).
// Sem JavaScript, o botão dentro do <noscript> continua a funcionar.
document.querySelectorAll('.js-autosubmit').forEach((field) => {
    field.addEventListener('change', () => {
        field.form?.requestSubmit();
    });
});
