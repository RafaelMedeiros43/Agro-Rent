<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;

/**
 * Carrinho do cliente, guardado na sessão: lista de ['machine_id', 'start_date', 'end_date'].
 */
class CartService
{
    public function __construct(
        private AvailabilityService $availability,
        private RentalService $rentals,
    ) {}

    /**
     * Linhas do carrinho com preço, total, e se foi preciso retirar máquinas que já não existem.
     */
    public function contents(): array
    {
        $cart = $this->lines();
        $machines = Machine::query()
            ->with(['equipmentModel.category', 'location'])
            ->whereKey(array_column($cart, 'machine_id'))
            ->get()
            ->keyBy('id');

        $existing = array_values(array_filter($cart, fn (array $line) => $machines->has($line['machine_id'])));
        $removed = count($existing) < count($cart);
        if ($removed) {
            session()->put('cart', $existing);
        }

        $items = collect($existing)->map(function (array $line, int $index) use ($machines) {
            $machine = $machines->get($line['machine_id']);
            $start = Carbon::parse($line['start_date']);
            $end = Carbon::parse($line['end_date']);

            return [
                'index' => $index,
                'machine' => $machine,
                'start_date' => $start,
                'end_date' => $end,
                'days' => $this->rentals->days($start, $end),
                'price' => $this->rentals->priceFor($machine, $start, $end),
            ];
        });

        $total = number_format($items->sum(fn (array $item) => (float) $item['price']), 2, '.', '');

        return ['items' => $items, 'total' => $total, 'removed' => $removed];
    }

    // Junta uma máquina, se estiver livre nessas datas e não repetida no carrinho
    public function add(array $data): void
    {
        $machine = Machine::query()->findOrFail($data['machine_id']);
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        $conflict = $this->availability->conflictFor($machine, $start, $end);
        if ($conflict) {
            throw new BusinessRuleException($conflict);
        }

        $cart = $this->lines();
        foreach ($cart as $line) {
            if (
                (int) $line['machine_id'] === $machine->id
                && Carbon::parse($line['start_date'])->lte($end)
                && Carbon::parse($line['end_date'])->gte($start)
            ) {
                throw new BusinessRuleException('A máquina já está no carrinho com datas sobrepostas.');
            }
        }

        $cart[] = [
            'machine_id' => $machine->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ];
        session()->put('cart', $cart);
    }

    // Tira uma linha (404 se não existir)
    public function remove(int $index): void
    {
        $cart = $this->lines();
        abort_unless(array_key_exists($index, $cart), 404);

        unset($cart[$index]);
        session()->put('cart', array_values($cart));
    }

    // Transforma o carrinho num pedido e esvazia-o
    public function submit(User $user): Payment
    {
        $payment = $this->rentals->submitCart($user, $this->lines());
        session()->forget('cart');

        return $payment;
    }

    private function lines(): array
    {
        return array_values(session('cart', []));
    }
}
