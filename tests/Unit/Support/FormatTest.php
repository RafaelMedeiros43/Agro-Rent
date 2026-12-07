<?php

namespace Tests\Unit\Support;

use App\Support\Format;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_money_formats_pt(): void
    {
        $this->assertSame('1 234,50 €', Format::money('1234.5'));
        $this->assertSame('0,00 €', Format::money(0));
        $this->assertSame('99,99 €', Format::money(99.99));
    }

    public function test_date_formats_pt(): void
    {
        $this->assertSame('07/12/2026', Format::date(Carbon::parse('2026-12-07')));
        $this->assertSame('—', Format::date(null));
    }
}
