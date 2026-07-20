@extends('layouts.app')

@section('content')
<div class="container-fluid reg-page py-2">

<style>
.reg-page .rg-grad{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.reg-page .reg-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.reg-page .reg-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.reg-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.5rem 1rem; white-space:nowrap; transition:background .15s ease; }
.reg-page .btn-hero:hover{ background:rgba(255,255,255,.28); color:#fff; }
.reg-page .reg-card{ border:0; border-radius:16px; overflow:hidden; box-shadow:0 6px 22px rgba(20,43,71,.07); transition:transform .15s ease, box-shadow .15s ease; }
.reg-page .reg-card:hover{ transform:translateY(-3px); box-shadow:0 12px 26px rgba(20,43,71,.12); }
.reg-page .reg-card .card-header{ border:0; padding:.7rem 1.1rem; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="reg-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="reg-hero-ico me-3"><i class="bi bi-collection"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Regímenes Tributarios</h2>
                <small style="opacity:.82;"><i class="bi bi-shield-check me-1"></i> Configuración de regímenes y sus obligaciones</small>
            </div>
        </div>
        @can('crear-regimen')
        <a href="{{ route('regimenes.create') }}" class="btn btn-hero">
            <i class="bi bi-plus-circle me-1"></i> Nuevo Régimen
        </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm"><i class="bi bi-check-circle me-1"></i> {{ session('success') }} <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm"><i class="bi bi-x-circle me-1"></i> {{ session('error') }} <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-3">
        @forelse($regimenes as $regimen)
        <div class="col-md-6 col-lg-4">
            <div class="card reg-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center rg-grad text-white">
                    <strong><i class="bi bi-shield-check me-1"></i> {{ $regimen->nombre }}</strong>
                    <span class="badge rounded-pill bg-light text-dark">{{ ucfirst($regimen->periodicidad) }}</span>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-2 small">
                        <li><i class="bi bi-calendar2 text-primary"></i> <strong>Día fijo de vencimiento:</strong>
                            {{ $regimen->dia_fijo ? 'Día ' . $regimen->dia_fijo : 'Según 9no dígito cédula' }}
                        </li>
                        @if($regimen->mes_vencimiento)
                        <li><i class="bi bi-calendar-month text-primary"></i> <strong>Mes específico:</strong>
                            {{ \Carbon\Carbon::create()->month($regimen->mes_vencimiento)->translatedFormat('F') }}
                        </li>
                        @endif
                        <li class="mt-1"><i class="bi bi-people text-primary"></i> <strong>Clientes asignados:</strong>
                            <span class="badge rounded-pill" style="background:#eef3fc;color:#2153b3;">{{ $regimen->clientes_count }}</span>
                        </li>
                    </ul>

                    <hr class="my-2">
                    <p class="small mb-1 text-muted"><i class="bi bi-list-check"></i> <strong>Tipos de obligación ({{ $regimen->tiposObligacion->count() }}):</strong></p>
                    @if($regimen->tiposObligacion->count())
                    <ul class="list-unstyled small ps-2 mb-0">
                        @foreach($regimen->tiposObligacion->take(5) as $tipo)
                        <li class="mb-1"><span class="badge rounded-pill me-1" style="background:#eef1f6;color:#5a6b85;">{{ ucfirst($tipo->periodicidad) }}</span> {{ $tipo->nombre }}</li>
                        @endforeach
                        @if($regimen->tiposObligacion->count() > 5)
                        <li class="text-muted">... y {{ $regimen->tiposObligacion->count() - 5 }} más</li>
                        @endif
                    </ul>
                    @else
                    <p class="small text-muted mb-0">Sin tipos de obligación aún. <a href="{{ route('tipos-obligacion.create') }}">Crear uno</a></p>
                    @endif
                </div>
                <div class="card-footer bg-transparent d-flex gap-2 border-0 pt-0">
                    @can('editar-regimen')
                    <a href="{{ route('regimenes.edit', $regimen) }}" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    @endcan
                    @can('borrar-regimen')
                    <form action="{{ route('regimenes.destroy', $regimen) }}" method="POST" onsubmit="return confirm('¿Eliminar este régimen?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Eliminar</button>
                    </form>
                    @endcan
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="alert alert-info text-center rounded-3 border-0 shadow-sm"><i class="bi bi-info-circle me-1"></i> No hay regímenes registrados aún. <a href="{{ route('regimenes.create') }}">Crear el primero</a>.</div>
        </div>
        @endforelse
    </div>
</div>
@endsection
