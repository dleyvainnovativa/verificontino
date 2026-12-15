@extends('admin.layout')
@section('title', 'Resumen · Gateway')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Resumen</h1>
    <span class="text-muted small">{{ $total }} sesiones en total</span>
</div>

<div class="row g-3 mb-4">
    @foreach (['completed' => '#1d8a54', 'failed' => '#c23b36', 'processing' => '#9a6a1e', 'created' => '#1a5fc4', 'expired' => '#9aa3b2'] as $key => $color)
    <div class="col-6 col-md">
        <div class="card h-100">
            <div class="card-body">
                <div class="stat">{{ $stats[$key]['total'] ?? 0 }}</div>
                <div class="stat-label"><span class="stat-dot" style="background: {{ $color }}"></span>{{ $stats[$key]['label'] ?? ucfirst($key) }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">Sesiones recientes</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Sesión</th><th>Integrador</th><th>Referencia</th><th>Estado</th><th>Decisión</th><th>Creada</th></tr>
            </thead>
            <tbody>
                @forelse ($recent as $s)
                <tr>
                    <td><a class="mono" href="{{ route('admin.sessions.show', $s) }}">{{ Str::limit($s->id, 8, '') }}</a></td>
                    <td>{{ $s->integrator?->name ?? '—' }}</td>
                    <td>{{ $s->reference ?? '—' }}</td>
                    <td><span class="b {{ $s->status->badgeClass() }}">{{ $s->status->label() }}</span></td>
                    <td>@include('admin.sessions._decision', ['result' => $s->result])</td>
                    <td class="text-muted small">{{ $s->created_at?->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aún no hay sesiones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
