@extends('admin.layout')
@section('title', 'Sesiones · Gateway')

@section('content')
<h1 class="h4 mb-3">Sesiones</h1>

<form class="row g-2 mb-3" method="GET">
    <div class="col-auto">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Referencia…">
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Sesión</th><th>Integrador</th><th>Referencia</th><th>Estado</th><th>Decisión</th><th>Creada</th></tr>
            </thead>
            <tbody>
                @forelse ($sessions as $s)
                <tr>
                    <td><a class="mono" href="{{ route('admin.sessions.show', $s) }}">{{ Str::limit($s->id, 8, '') }}</a></td>
                    <td>{{ $s->integrator?->name ?? '—' }}</td>
                    <td>{{ $s->reference ?? '—' }}</td>
                    <td><span class="b {{ $s->status->badgeClass() }}">{{ $s->status->label() }}</span></td>
                    <td>@include('admin.sessions._decision', ['result' => $s->result])</td>
                    <td class="text-muted small">{{ $s->created_at?->format('Y-m-d H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Ninguna sesión coincide.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $sessions->links('admin.pagination') }}
@endsection
