{{-- Tabela curta de alugueres do cliente (usada no dashboard). Espera: $rentals, $empty (texto) --}}
@use('App\Support\Format')

@if ($rentals->isEmpty())
    <div class="card-body text-muted small">{{ $empty }}</div>
@else
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Máquina</th>
                    <th>Datas</th>
                    <th>Estado</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rentals as $rental)
                    <tr>
                        <td>
                            @if (Route::has('rentals.show'))
                                <a href="{{ route('rentals.show', $rental) }}">{{ $rental->machine->display_name }}</a>
                            @else
                                {{ $rental->machine->display_name }}
                            @endif
                        </td>
                        <td class="small">{{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}</td>
                        <td><x-status-badge :status="$rental->status" /></td>
                        <td class="text-end">{{ Format::money($rental->total_price + $rental->penalty_price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
