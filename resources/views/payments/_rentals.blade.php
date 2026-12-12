{{-- Alugueres de um pagamento. $rota = nome da rota do detalhe (cliente ou admin) --}}
@use('App\Support\Format')

<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr><th>Máquina</th><th>Datas</th><th>Estado</th><th class="text-end">Preço</th><th class="text-end">Penalização</th></tr>
        </thead>
        <tbody>
            @foreach ($payment->rentals as $rental)
                <tr>
                    <td><a href="{{ route($rota, $rental) }}">{{ $rental->machine->display_name }}</a></td>
                    <td>{{ Format::date($rental->start_date) }} a {{ Format::date($rental->end_date) }}</td>
                    <td><x-status-badge :status="$rental->status" /></td>
                    <td class="text-end">{{ Format::money($rental->total_price) }}</td>
                    <td class="text-end">{{ Format::money($rental->penalty_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="card-body small text-muted mb-0">Os alugueres rejeitados ou cancelados não entram no total.</p>
