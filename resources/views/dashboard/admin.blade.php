{{--
    Dashboard do administrador (RF20). Elemento A (números do DashboardStats).
    Variáveis esperadas:
      $machinesByStatus     array<string,int>  ex.: ['disponivel' => 180, 'manutencao' => 15, 'indisponivel' => 5]
      $activeRentalsCount   int
      $pendingRentalsCount  int
      $overdueRentals       Collection<Rental>  (com user e machine.equipmentModel carregados)
      $topMachines          Collection<Machine> (com rentals_count e equipmentModel carregados)
      $revenue              string  (soma dos pagamentos "pago")
      $revenueByMonth       array<string,string>  ex.: ['2026-07' => '1250.00', ...]
--}}
@extends('layouts.app')

@section('title', 'Dashboard')

@use('App\Enums\MachineStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Dashboard" subtitle="Resumo da atividade da AgroRent" />

    {{-- Números principais --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Máquinas" :value="array_sum($machinesByStatus)" icon="tractor" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Alugueres ativos" :value="$activeRentalsCount" icon="wheat" variant="info" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Pedidos pendentes" :value="$pendingRentalsCount" icon="calendar" variant="wheat" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Receita (pagamentos pagos)" :value="Format::money($revenue)" icon="euro" />
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Máquinas por estado</div>
                <div class="card-body">
                    <canvas id="machinesChart" height="240" aria-label="Gráfico de máquinas por estado" role="img"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Receita por mês</div>
                <div class="card-body">
                    <canvas id="revenueChart" height="240" aria-label="Gráfico de receita por mês" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Devoluções em atraso --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>Devoluções em atraso</span>
                    <span class="badge text-bg-danger">{{ $overdueRentals->count() }}</span>
                </div>
                @if ($overdueRentals->isEmpty())
                    <div class="card-body text-muted">Não há devoluções em atraso.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Máquina</th>
                                    <th>Cliente</th>
                                    <th>Devolução prevista</th>
                                    <th class="text-end">Dias</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($overdueRentals as $rental)
                                    <tr>
                                        <td>
                                            @if (Route::has('admin.rentals.show'))
                                                <a href="{{ route('admin.rentals.show', $rental) }}">{{ $rental->machine->display_name }}</a>
                                            @else
                                                {{ $rental->machine->display_name }}
                                            @endif
                                            <div class="small text-muted">{{ $rental->machine->license_plate }}</div>
                                        </td>
                                        <td>{{ $rental->user->name }}</td>
                                        <td>{{ Format::date($rental->max_date_return) }}</td>
                                        <td class="text-end text-danger fw-bold">{{ (int) $rental->max_date_return->diffInDays(today()) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Top 5 máquinas mais alugadas --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Máquinas mais alugadas</div>
                <ol class="list-group list-group-flush list-group-numbered">
                    @forelse ($topMachines as $machine)
                        <li class="list-group-item d-flex justify-content-between align-items-start">
                            <div class="ms-2 me-auto">
                                <div class="fw-semibold">{{ $machine->display_name }}</div>
                                <span class="small text-muted">{{ $machine->license_plate }}</span>
                            </div>
                            <span class="badge text-bg-primary rounded-pill">{{ $machine->rentals_count }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Ainda não há alugueres.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- Chart.js só nesta página (módulo: corre antes do DOMContentLoaded do script abaixo) --}}
    @vite('resources/js/charts.js')
    @php
        // Dados para os gráficos (passados ao JavaScript com @json)
        $statusLabels = array_map(fn ($value) => MachineStatus::from($value)->label(), array_keys($machinesByStatus));
        $monthLabels = array_map(fn ($ym) => \Carbon\Carbon::createFromFormat('Y-m', $ym)->format('m/Y'), array_keys($revenueByMonth));
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Cores do tema: verde (disponível), amarelo (manutenção), vermelho (indisponível)
            new Chart(document.getElementById('machinesChart'), {
                type: 'doughnut',
                data: {
                    labels: @json($statusLabels),
                    datasets: [{ data: @json(array_values($machinesByStatus)), backgroundColor: ['#4caf50', '#f2b705', '#c0392b'] }],
                },
                options: { plugins: { legend: { position: 'bottom' } } },
            });

            new Chart(document.getElementById('revenueChart'), {
                type: 'bar',
                data: {
                    labels: @json($monthLabels),
                    datasets: [{
                        label: 'Receita (€)',
                        data: @json(array_map('floatval', array_values($revenueByMonth))),
                        backgroundColor: '#2f7d32',
                        borderRadius: 6,
                    }],
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } },
                },
            });
        });
    </script>
@endpush
