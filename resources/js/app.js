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

// Calendário de disponibilidade (detalhe da máquina, catalog/_calendar.blade.php).
// 1.º clique = "De"; 2.º clique = "Até" e mostra logo o preço. Não deixa escolher um intervalo que
// passe por um dia ocupado. Quem decide de verdade é o servidor (AvailabilityService::conflictFor).
document.querySelectorAll('.js-booking-calendar').forEach((calendar) => {
    const form = calendar.closest('form');
    const start = form.querySelector('.js-start-date');
    const end = form.querySelector('.js-end-date');
    const status = calendar.querySelector('.js-calendar-status');
    const busy = JSON.parse(calendar.dataset.busy || '[]');
    // "2027-01-05" → "05/01/2027"
    const show = (date) => date.split('-').reverse().join('/');

    // Marca os dias escolhidos (aria-pressed) para se verem a verde
    const mark = () => {
        calendar.querySelectorAll('button[data-date]').forEach((day) => {
            const date = day.dataset.date;
            const chosen = end.value
                ? date >= start.value && date <= end.value
                : date === start.value;
            day.setAttribute('aria-pressed', chosen ? 'true' : 'false');
        });
    };

    // Setas do mês: levam o "De" (e o "Até") escolhidos com toques, que ainda não estão no endereço
    calendar.querySelectorAll('.js-calendar-month').forEach((arrow) => {
        arrow.addEventListener('click', (event) => {
            const url = new URL(arrow.href);
            url.searchParams.delete('start_date');
            url.searchParams.delete('end_date');
            if (start.value) {
                url.searchParams.set('start_date', start.value);
            }
            if (end.value) {
                url.searchParams.set('end_date', end.value);
            }
            event.preventDefault();
            window.location.href = url.toString();
        });
    });

    calendar.addEventListener('click', (event) => {
        const day = event.target.closest('button[data-date]');
        if (!day || day.disabled) {
            return;
        }
        const date = day.dataset.date;

        // Novo início: ainda não havia início, já havia intervalo completo, ou escolheu um dia antes do início
        if (!start.value || end.value || date < start.value) {
            start.value = date;
            end.value = '';
            end.min = date;
            mark();
            status.textContent = `Início: ${show(date)}. Agora toque no último dia.`;
            return;
        }

        // Fim: não pode haver nenhum dia ocupado entre o início e o fim
        if (busy.some((busyDay) => busyDay >= start.value && busyDay <= date)) {
            status.textContent = 'Há dias ocupados neste intervalo. Escolha um último dia antes do primeiro dia ocupado.';
            return;
        }

        end.value = date;
        mark();
        status.textContent = `De ${show(start.value)} a ${show(date)}. A calcular o preço…`;
        form.requestSubmit();
    });
});
