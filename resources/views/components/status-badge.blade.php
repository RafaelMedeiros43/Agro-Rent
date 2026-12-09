{{--
    Badge de estado para qualquer enum com label() e badge() (MachineStatus, RentalStatus, PaymentStatus).
    Uso: <x-status-badge :status="$rental->status" />
--}}
@props(['status'])

<span {{ $attributes->class(['badge', 'text-bg-'.$status->badge()]) }}>{{ $status->label() }}</span>
