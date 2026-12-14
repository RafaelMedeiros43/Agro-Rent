{{--
    Calendário de disponibilidade (dentro do formulário das datas, no detalhe da máquina).
    Variáveis: $calendar (BookingCalendar::months), $busyDates, $previousMonthUrl, $nextMonthUrl.
    Cada dia é um botão: os ocupados e os passados estão desativados (cinzento) e dizem porquê no aria-label.
    O JavaScript (resources/js/app.js) preenche "De" e "Até" com dois cliques e mostra o preço;
    sem JavaScript, os campos de data por baixo continuam a funcionar.
--}}
<div class="booking-calendar js-booking-calendar mb-3" data-busy='@json($busyDates)'>
    <div class="booking-calendar__nav">
        @if ($previousMonthUrl)
            <a href="{{ $previousMonthUrl }}" class="btn btn-outline-primary js-calendar-month" aria-label="Mês anterior">
                <x-icon name="arrow-left" :size="18" />
            </a>
        @else
            <span class="btn btn-outline-primary disabled" aria-hidden="true"><x-icon name="arrow-left" :size="18" /></span>
        @endif
        <p class="booking-calendar__hint mb-0">Escolha o 1.º e o último dia</p>
        <a href="{{ $nextMonthUrl }}" class="btn btn-outline-primary js-calendar-month" aria-label="Mês seguinte">
            <x-icon name="arrow-right" :size="18" />
        </a>
    </div>

    @foreach ($calendar as $month)
        <table class="booking-calendar__month">
            <caption>{{ ucfirst($month['label']) }}</caption>
            <thead>
                <tr>
                    {{-- A semana começa à segunda; mostra-se a inicial e o nome completo fica no title --}}
                    @foreach (['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo'] as $weekday)
                        <th scope="col"><abbr title="{{ $weekday }}">{{ mb_strtoupper(mb_substr($weekday, 0, 1)) }}</abbr></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($month['weeks'] as $week)
                    <tr>
                        @foreach ($week as $day)
                            <td>
                                @if ($day)
                                    <button type="button"
                                            class="booking-calendar__day @if ($day['busy']) is-busy @elseif ($day['past']) is-past @endif"
                                            data-date="{{ $day['date'] }}" aria-label="{{ $day['label'] }}"
                                            aria-pressed="{{ $day['selected'] ? 'true' : 'false' }}"
                                            @disabled(! $day['free'])>{{ $day['number'] }}</button>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <ul class="booking-calendar__legend list-unstyled" aria-hidden="true">
        <li><span class="booking-calendar__swatch"></span> Livre</li>
        <li><span class="booking-calendar__swatch is-busy"></span> Ocupado</li>
        <li><span class="booking-calendar__swatch is-selected"></span> As suas datas</li>
    </ul>

    {{-- Mensagens do JavaScript (ex.: "Há dias ocupados neste intervalo"), lidas pelos leitores de ecrã --}}
    <p class="booking-calendar__status js-calendar-status mb-0" aria-live="polite">
        @if ($pendingStart)
            Início: {{ \App\Support\Format::date($pendingStart) }}. Agora toque no último dia.
        @endif
    </p>
</div>
