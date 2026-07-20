@extends('layouts.app')

@section('content')
<div class="container adm-page py-2">

<style>
.adm-page .adm-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.adm-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.45rem .9rem; white-space:nowrap; transition:background .15s ease; }
.adm-page .btn-hero:hover{ background:rgba(255,255,255,.30); color:#fff; }
.adm-page .adm-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.adm-page .adm-head{ color:#fff; padding:.6rem 1.1rem; display:flex; align-items:center; gap:.6rem; background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-head h5{ margin:0; font-weight:600; font-size:1rem; }
.adm-page .form-control:focus, .adm-page .form-select:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
.adm-page .btn-success{ background:linear-gradient(135deg,#1b5e43,#2f8f63); border:0; }
.adm-page .btn-success:hover{ background:linear-gradient(135deg,#164d37,#277a53); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-person-plus-fill"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Crear Usuario</h2>
                <small style="opacity:.82;"><i class="bi bi-person-badge me-1"></i> Registra un nuevo miembro del equipo</small>
            </div>
        </div>
        <a href="{{ route('usuarios.index') }}" class="btn btn-hero"><i class="bi bi-arrow-left me-1"></i> Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 shadow-sm">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Revisa los siguientes errores:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('usuarios.store') }}" method="POST">
        @csrf
        <div class="adm-card mb-4">
            <div class="adm-head"><i class="bi bi-person-vcard-fill"></i><h5>Datos del Usuario</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <!-- Primera columna -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user me-1"></i> Nombre:</label>
                            <input type="text" name="nombre" class="form-control" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user me-1"></i> Apellido:</label>
                            <input type="text" name="apellido" class="form-control" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-envelope me-1"></i> Email:</label>
                            <input type="email" name="email" class="form-control" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-barcode me-1"></i> Código:</label>
                            <input type="text" name="codigo" class="form-control" required maxlength="20">
                        </div>
                    </div>

                    <!-- Segunda columna -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-lock me-1"></i> Contraseña:</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                            <small class="form-text text-muted">
                                La contraseña debe tener al menos 8 caracteres y contener:
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos una letra mayúscula (A-Z)</li>
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos un número (0-9)</li>
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos un carácter especial (@$!%*?&.)</li>
                                    <li><i class="fas fa-times-circle text-danger"></i> No puede contener espacios ni estos caracteres: ' " = ; ` & | < > ^ ( ) { } [ ]</li>
                                </ul>
                            </small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-toggle-on me-1"></i> Estado:</label>
                            <select name="estado" class="form-select">
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user-tag me-1"></i> Roles:</label>
                            <select name="roles[]" class="form-select" multiple>
                                @foreach($roles as $role)
                                    <option value="{{ $role }}">{{ $role }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success px-4">
                <i class="bi bi-save me-1"></i> Guardar
            </button>
            <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary px-4">
                <i class="fas fa-arrow-left me-1"></i> Regresar
            </a>
        </div>
    </form>
</div>
@endsection
