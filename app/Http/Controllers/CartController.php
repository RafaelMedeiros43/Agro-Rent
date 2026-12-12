<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    /** GET /carrinho */
    public function index(): View|RedirectResponse
    {
        $cart = $this->carts->contents();

        return $cart['removed']
            ? redirect()->route('cart.index')->with('error', 'Uma máquina removida do catálogo foi retirada do carrinho.')
            : view('cart.index', $cart);
    }

    /** POST /carrinho */
    public function add(AddToCartRequest $request): RedirectResponse
    {
        $this->carts->add($request->validated());

        return redirect()->route('cart.index')->with('success', 'Máquina adicionada ao carrinho.');
    }

    /** DELETE /carrinho/{index} */
    public function remove(int $index): RedirectResponse
    {
        $this->carts->remove($index);

        return redirect()->route('cart.index')->with('success', 'Máquina removida do carrinho.');
    }

    /** POST /carrinho/submeter */
    public function submit(Request $request): RedirectResponse
    {
        $payment = $this->carts->submit($request->user());

        return redirect()->route('payments.show', $payment)->with('success', 'Pedido submetido com sucesso.');
    }
}
