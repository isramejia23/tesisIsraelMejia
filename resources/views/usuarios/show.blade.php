@extends('layouts.app')

@section('content')
<div class="container adm-page py-2">

<style>
.adm-page .adm-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-hero-ico{ width:54px; height:54px; border-radius:14px; display:inline-flex; align-items:center; justify-content:center; font-size:1.6rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.adm-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.45rem .9rem; white-space:nowrap; transition:background .15s ease; }
.adm-page .btn-hero:hover{ background:rgba(255,255,255,.30); color:#fff; }
.adm-page .adm-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.adm-page .adm-head{ color:#fff; padding:.6rem 1.1rem; display:flex; align-items:center; gap:.6rem; background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-head h5{ margin:0; font-weight:600; font-size:1rem; }
.adm-page .info-label{ font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#7a869c; font-weight:600; margin-bottom:.2rem; }
.adm-page .info-value{ background:#f7f9fc; border-radius:10px; padding:.55rem .8rem; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-person-badge"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.4rem;">{{ $user->nombre }} {{ $user->apellido }}</h2>
                <small style="opacity:.82;"><i class="bi bi-info-circle me-1"></i> Detalles del usuario</small>
            </div>
        </div>
        <a href="{{ route('usuarios.index') }}" class="btn btn-hero"><i class="bi bi-arrow-left me-1"></i> Volver</a>
    </div>

    <div class="adm-card">
        <div class="adm-head"><i class="bi bi-person-lines-fill"></i><h5>Información del Usuario</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="info-label">Nombre</div>
                    <div class="info-value">{{ $user->nombre }}</div>
                </div>
                <div class="col-md-6">
                    <div class="info-label">Apellido</div>
                    <div class="info-value">{{ $user->apellido }}</div>
                </div>
                <div class="col-md-6">
                    <div class="info-label">Email</div>
                    <div class="info-value"><i class="bi bi-envelope me-1 text-muted"></i>{{ $user->email }}</div>
                </div>
                <div class="col-md-6">
                    <div class="info-label">Estado</div>
                    <div class="info-value">
                        @if($user->estado == 'Activo')
                            <span class="badge rounded-pill px-3 py-2" style="background:#e6f4ea;color:#2b8a3e;"><i class="bi bi-check-circle me-1"></i>Activo</span>
                        @else
                            <span class="badge rounded-pill px-3 py-2" style="background:#ffe3e3;color:#c92a2a;"><i class="bi bi-x-circle me-1"></i>{{ $user->estado }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-12">
                    <div class="info-label">Roles</div>
                    <div class="info-value">
                        @forelse($user->roles as $role)
                            <span class="badge rounded-pill" style="background:#e7f1ff;color:#13569d;"><i class="bi bi-shield-fill me-1"></i>{{ $role->name }}</span>
                        @empty
                            <span class="text-muted">Sin roles asignados</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
