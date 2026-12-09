<?php

namespace Tests\Unit\Models;

use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_reports_only_its_owning_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $rental = Rental::factory()->for(Machine::factory())->for($owner)->create();

        $this->assertTrue($rental->isOwnedBy($owner));
        $this->assertFalse($rental->isOwnedBy($otherUser));
    }

    public function test_payment_belongs_to_a_user_with_at_least_one_rental_in_it(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $payment = Payment::factory()->create();
        Rental::factory()->for(Machine::factory())->for($payment)->for($owner)->create();

        $this->assertTrue($payment->belongsToUser($owner));
        $this->assertFalse($payment->belongsToUser($otherUser));
    }
}
