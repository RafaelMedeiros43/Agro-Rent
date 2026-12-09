<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\AddToCartRequest;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(RentalService $rentals): View|RedirectResponse
    {
        $cart = array_values(session('cart', []));
        $machineIds = array_unique(array_column($cart, 'machine_id'));
        $machines = Machine::query()
            ->with(['equipmentModel.category', 'location'])
            ->whereKey($machineIds)
            ->get()
            ->keyBy('id');

        $missingMachineIds = array_diff($machineIds, $machines->keys()->all());
        if ($missingMachineIds !== []) {
            $cart = array_values(array_filter($cart, fn (array $item) => $machines->has($item['machine_id'])));
            session()->put('cart', $cart);

            return redirect()->route('cart.index')->with('error', 'Uma máquina removida do catálogo foi retirada do carrinho.');
        }

        $items = collect($cart)->map(function (array $item, int $index) use ($machines, $rentals) {
            $machine = $machines->get($item['machine_id']);
            $start = Carbon::parse($item['start_date']);
            $end = Carbon::parse($item['end_date']);

            return [
                'index' => $index,
                'machine' => $machine,
                'start_date' => $start,
                'end_date' => $end,
                'days' => $rentals->days($start, $end),
                'price' => $rentals->priceFor($machine, $start, $end),
            ];
        });

        $total = number_format($items->sum(fn (array $item) => (float) $item['price']), 2, '.', '');

        return view('cart.index', compact('items', 'total'));
    }

    public function add(AddToCartRequest $request, AvailabilityService $availability): RedirectResponse
    {
        $data = $request->validated();
        $machine = Machine::query()->findOrFail($data['machine_id']);
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $conflict = $availability->conflictFor($machine, $start, $end);

        if ($conflict) {
            return back()->withInput()->with('error', $conflict);
        }

        $cart = array_values(session('cart', []));
        foreach ($cart as $item) {
            if (
                (int) $item['machine_id'] === $machine->id
                && Carbon::parse($item['start_date'])->lte($end)
                && Carbon::parse($item['end_date'])->gte($start)
            ) {
                return back()->withInput()->with('error', 'A máquina já está no carrinho com datas sobrepostas.');
            }
        }

        $cart[] = [
            'machine_id' => $machine->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ];
        session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Máquina adicionada ao carrinho.');
    }

    public function remove(int $index): RedirectResponse
    {
        $cart = array_values(session('cart', []));
        abort_unless(array_key_exists($index, $cart), 404);

        unset($cart[$index]);
        session()->put('cart', array_values($cart));

        return redirect()->route('cart.index')->with('success', 'Máquina removida do carrinho.');
    }

    public function submit(Request $request, RentalService $rentals): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            $payment = $rentals->submitCart($user, session('cart', []));
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        session()->forget('cart');

        return redirect()->route('payments.show', $payment)->with('success', 'Pedido submetido com sucesso.');
    }
}
