@php
    $map = [
        'approved' => ['Aprobada', 'b--ok'],
        'rejected' => ['Rechazada', 'b--bad'],
        'review' => ['Revisión', 'b--warn'],
    ];
    $d = $result?->decision?->value;
@endphp
@if ($d && isset($map[$d]))
    <span class="b {{ $map[$d][1] }} b--dot">{{ $map[$d][0] }}</span>
@else
    <span class="text-muted">—</span>
@endif
