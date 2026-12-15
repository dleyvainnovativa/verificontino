@extends('admin.layout')
@section('title', 'Sesión · Gateway')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <a href="{{ route('admin.sessions.index') }}" class="small text-decoration-none">&larr; Sesiones</a>
        <h1 class="h5 mb-0 mono">{{ $session->id }}</h1>
    </div>
    <span class="b {{ $session->status->badgeClass() }}">{{ $session->status->label() }}</span>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card mb-3">
            <div class="card-header">Resultado</div>
            <div class="card-body">
                @if ($session->result)
                    @php($r = $session->result)
                    <div class="mb-3">@include('admin.sessions._decision', ['result' => $r])</div>
                    <table class="table table-sm mb-2">
                        <tbody>
                            <tr><td>OCR legible</td><td>@include('admin.sessions._bool', ['v' => $r->ocr_ok])</td></tr>
                            <tr><td>INE en lista nominal</td><td>@include('admin.sessions._bool', ['v' => $r->verificamex_valid])</td></tr>
                            <tr><td>Rostro coincide</td><td>@include('admin.sessions._bool', ['v' => $r->face_matched])</td></tr>
                            <tr><td>Puntaje de rostro</td><td class="mono">{{ $r->face_score !== null ? number_format($r->face_score, 4) : '—' }}</td></tr>
                            <tr><td>Prueba de vida superada</td><td>@include('admin.sessions._bool', ['v' => $r->liveness_ok])</td></tr>
                        </tbody>
                    </table>
                    @if (!empty($r->reason_codes))
                        <div class="small text-muted">Motivos:
                            @foreach ($r->reason_codes as $code)<span class="b b--muted mono">{{ $code }}</span> @endforeach
                        </div>
                    @endif
                @else
                    <p class="text-muted mb-0">Aún sin decisión.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Entregas de webhook</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Evento</th><th>Intentos</th><th>Último estado</th><th>Entregado</th></tr></thead>
                    <tbody>
                        @forelse ($session->webhookDeliveries as $w)
                        <tr>
                            <td class="mono small">{{ $w->event }}</td>
                            <td>{{ $w->attempts }}</td>
                            <td>{{ $w->last_status ?? '—' }}</td>
                            <td class="small">{{ $w->delivered_at?->format('Y-m-d H:i') ?? 'pendiente' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-muted text-center py-3">Ninguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header">Sesión</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted">Integrador</dt><dd class="col-7">{{ $session->integrator?->name ?? '—' }}</dd>
                    <dt class="col-5 text-muted">Referencia</dt><dd class="col-7">{{ $session->reference ?? '—' }}</dd>
                    <dt class="col-5 text-muted">Creada</dt><dd class="col-7">{{ $session->created_at?->format('Y-m-d H:i') }}</dd>
                    <dt class="col-5 text-muted">Completada</dt><dd class="col-7">{{ $session->completed_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Media capturada</div>
            <ul class="list-group list-group-flush small">
                @forelse ($session->media as $m)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $m->type->value }}</span>
                    <span class="text-muted mono">{{ $m->size ? number_format($m->size / 1024) . ' KB' : '—' }}</span>
                </li>
                @empty
                <li class="list-group-item text-muted">Sin media.</li>
                @endforelse
            </ul>
            <div class="card-footer small text-muted">La media biométrica se almacena cifrada; no se muestra aquí.</div>
        </div>
    </div>
</div>
@endsection
