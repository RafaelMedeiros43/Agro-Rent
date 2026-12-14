<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Calendário de disponibilidade do detalhe da máquina.
 * Só prepara os dados para a view (que dias mostrar e como); a regra de conflito continua no
 * AvailabilityService::conflictFor, que é quem decide ao adicionar ao carrinho e ao aprovar.
 */
class BookingCalendar
{
    /**
     * Meses a mostrar a partir de $first (1.º dia do mês).
     * Cada mês: ['label' => 'janeiro de 2027', 'weeks' => [[dia|null × 7], ...]].
     * Cada dia: ['date' => 'Y-m-d', 'number' => 1..31, 'label' => '11 de janeiro, ocupado',
     *            'past' => bool, 'busy' => bool, 'free' => bool, 'selected' => bool].
     * As semanas começam à segunda-feira; as casas antes do dia 1 e depois do fim do mês são null.
     *
     * @param  array<int, array{start: CarbonInterface, end: CarbonInterface}>  $busyPeriods  períodos ocupados
     */
    public static function months(CarbonInterface $first, int $count, array $busyPeriods, ?CarbonInterface $selectedStart = null, ?CarbonInterface $selectedEnd = null): array
    {
        $busy = array_flip(self::busyDates($busyPeriods));
        $months = [];

        for ($m = 0; $m < $count; $m++) {
            $month = Carbon::parse($first)->startOfMonth()->addMonthsNoOverflow($m);
            $weeks = [];
            // Casas vazias antes do dia 1 (dayOfWeekIso: segunda = 1 ... domingo = 7)
            $week = array_fill(0, $month->dayOfWeekIso - 1, null);

            for ($day = $month->copy(); $day->month === $month->month; $day->addDay()) {
                $date = $day->toDateString();
                $past = $day->lt(today());
                $isBusy = isset($busy[$date]);
                $selected = $selectedStart && $selectedEnd && $day->betweenIncluded($selectedStart, $selectedEnd);

                $week[] = [
                    'date' => $date,
                    'number' => $day->day,
                    'label' => $day->locale('pt')->translatedFormat('j \d\e F').($isBusy ? ', ocupado' : ($past ? ', já passou' : ', livre')),
                    'past' => $past,
                    'busy' => $isBusy,
                    'free' => ! $past && ! $isBusy,
                    'selected' => (bool) $selected,
                ];

                // Semana completa: começa outra
                if (count($week) === 7) {
                    $weeks[] = $week;
                    $week = [];
                }
            }

            // Casas vazias depois do último dia
            if ($week) {
                $weeks[] = array_pad($week, 7, null);
            }

            $months[] = [
                'label' => $month->locale('pt')->translatedFormat('F \d\e Y'),
                'weeks' => $weeks,
            ];
        }

        return $months;
    }

    /**
     * Todos os dias ocupados ('Y-m-d'), por ordem, a partir dos períodos.
     * Também vai para o JavaScript, que não deixa escolher um intervalo que passe por um destes dias.
     */
    public static function busyDates(array $busyPeriods): array
    {
        $dates = [];

        foreach ($busyPeriods as $period) {
            for ($day = Carbon::parse($period['start']); $day->lte($period['end']); $day->addDay()) {
                $dates[$day->toDateString()] = true;
            }
        }

        $dates = array_keys($dates);
        sort($dates);

        return $dates;
    }
}
