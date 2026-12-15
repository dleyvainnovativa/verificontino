@extends('admin.layout')
@section('title', 'Integradores · Gateway')

@section('content')
<h1 class="h4 mb-3">Integradores</h1>

@if (session('new_api_key'))
<div class="alert alert-success">
    <div class="fw-semibold mb-1">Llave API de {{ session('new_integrator') }} — cópiala ahora, no se volverá a mostrar:</div>
    <code class="user-select-all">{{ session('new_api_key') }}</code>
</div>
@endif

<div class="row g-3">
    <div class="col-md-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Nombre</th><th>Prefijo de llave</th><th>Sesiones</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($integrators as $i)
                        <tr>
                            <td>{{ $i->name }}</td>
                            <td class="mono small">{{ $i->api_key_prefix }}…</td>
                            <td>{{ $i->sessions_count }}</td>
                            <td>
                                <span class="b {{ $i->isActive() ? 'b--ok' : 'b--muted' }}">{{ $i->isActive() ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.integrators.toggle', $i) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary">{{ $i->isActive() ? 'Desactivar' : 'Activar' }}</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-muted text-center py-4">Aún no hay integradores.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Nuevo integrador</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.integrators.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input name="name" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL de webhook (opcional)</label>
                        <input name="webhook_url" class="form-control @error('webhook_url') is-invalid @enderror" placeholder="https://…">
                        @error('webhook_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100">Crear y generar llave</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
