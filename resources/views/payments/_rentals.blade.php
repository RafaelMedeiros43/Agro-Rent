{{--
    Tabela dos alugueres de um pagamento (usada no cliente e no admin).
    Espera: $payment (com rentals.machine carregado), $admin (bool: links para a área de admin)
--}}
@use('App\Enums\RentalStatus')
@use('App\Support\Format')

<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead>
            <tr>
                <th>Máquina</th>
                <th>Datas</th>
                <th>Estado</th>
                <th class="text-end">Preço</th>
                <th class="text-end">Penalização</th>
                <th class="text-end">Conta para o total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payment->rentals as $rental)
                @php $counts = ! in_array($rental->status, [RentalStatus::Rejeitado, RentalStatus::Cancelado], true); @endphp
                <tr @class(['text-muted' => ! $counts])>
                    <td>
                        @php $route = $admin ? 'admin.rentals.show' : 'rentals.show'; @endphp
                        @if (Route::has($route))
                            <a href="{{ route($route, $rental) }}">{{ $rental->machine->display_name }}</a>
                        @else
                            {{ $rental->machine->display_name }}
                        @endif
                        <div class="small text-muted">{{ $rental->machine->license_plate }}</div>
                    </td>
                    <td class="small">{{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}</td>
                    <td><x-status-badge :status="$rental->status" /></td>
                    <td class="text-end">{{ Format::money($rental->total_price) }}</td>
                    <td class="text-end {{ $rental->penalty_price > 0 ? 'text-danger' : '' }}">{{ Format::money($rental->penalty_price) }}</td>
                    <td class="text-end">{{ $counts ? 'Sim' : 'Não' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-end">Total do pagamento</th>
                <th class="text-end">{{ Format::money($payment->total_amount) }}</th>
            </tr>
        </tfoot>
    </table>
</div>
