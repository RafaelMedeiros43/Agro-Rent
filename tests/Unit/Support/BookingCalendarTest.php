<?php

namespace Tests\Unit\Support;

use App\Support\BookingCalendar;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Calendário de disponibilidade do detalhe da máquina (Elemento B).
 */
class BookingCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // "Hoje" é 01/01/2027 (uma sexta-feira)
        $this->travelTo('2027-01-01');
    }

    // Procura um dia na grelha do mês
    private function day(array $month, string $date): ?array
    {
        foreach ($month['weeks'] as $week) {
            foreach ($week as $day) {
                if ($day && $day['date'] === $date) {
                    return $day;
                }
            }
        }

        return null;
    }

    public function test_months_have_weeks_of_seven_days_starting_on_monday(): void
    {
        $months = BookingCalendar::months(Carbon::parse('2027-01-01'), 2, []);

        $this->assertCount(2, $months);
        $this->assertSame('janeiro de 2027', $months[0]['label']);
        $this->assertSame('fevereiro de 2027', $months[1]['label']);

        foreach ($months[0]['weeks'] as $week) {
            $this->assertCount(7, $week);
        }
        // 01/01/2027 é sexta: a 1.ª semana tem 4 casas vazias (segunda a quinta)
        $this->assertSame([null, null, null, null], array_slice($months[0]['weeks'][0], 0, 4));
        $this->assertSame('2027-01-01', $months[0]['weeks'][0][4]['date']);
    }

    public function test_busy_and_past_days_cannot_be_chosen(): void
    {
        $busy = [['start' => Carbon::parse('2027-01-10'), 'end' => Carbon::parse('2027-01-12')]];
        [$january] = BookingCalendar::months(Carbon::parse('2027-01-01'), 1, $busy);

        $this->assertTrue($this->day($january, '2027-01-01')['free']);
        $this->assertFalse($this->day($january, '2027-01-10')['free']);
        $this->assertTrue($this->day($january, '2027-01-10')['busy']);
        $this->assertFalse($this->day($january, '2027-01-12')['free']);
        $this->assertTrue($this->day($january, '2027-01-13')['free']);

        // Dias passados: mostra-se dezembro de 2026 só para confirmar que ficam bloqueados
        [$december] = BookingCalendar::months(Carbon::parse('2026-12-01'), 1, []);
        $this->assertFalse($this->day($december, '2026-12-31')['free']);
        $this->assertTrue($this->day($december, '2026-12-31')['past']);
    }

    public function test_chosen_dates_are_marked(): void
    {
        [$january] = BookingCalendar::months(Carbon::parse('2027-01-01'), 1, [], Carbon::parse('2027-01-05'), Carbon::parse('2027-01-07'));

        $this->assertTrue($this->day($january, '2027-01-05')['selected']);
        $this->assertTrue($this->day($january, '2027-01-06')['selected']);
        $this->assertTrue($this->day($january, '2027-01-07')['selected']);
        $this->assertFalse($this->day($january, '2027-01-08')['selected']);
    }

    public function test_busy_dates_lists_every_busy_day(): void
    {
        $busy = [
            ['start' => Carbon::parse('2027-01-10'), 'end' => Carbon::parse('2027-01-11')],
            ['start' => Carbon::parse('2027-01-20'), 'end' => Carbon::parse('2027-01-20')],
        ];

        $this->assertSame(['2027-01-10', '2027-01-11', '2027-01-20'], BookingCalendar::busyDates($busy));
    }
}
