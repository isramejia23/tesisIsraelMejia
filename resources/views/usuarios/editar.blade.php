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
.adm-page .form-check-input:checked{ background-color:#2153b3; border-color:#2153b3; }
.adm-page .btn-primary{ background:linear-gradient(135deg,#13317f,#2153b3); border:0; }
.adm-page .btn-primary:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-person-gear"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Editar Usuario</h2>
                <small style="opacity:.82;"><i class="bi bi-pencil-square me-1"></i> {{ $usuario->nombre }} {{ $usuario->apellido }}</small>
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

    <form action="{{ route('usuarios.update', $usuario->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="adm-card mb-4">
            <div class="adm-head"><i class="bi bi-person-vcard-fill"></i><h5>Datos del Usuario</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <!-- Primera columna -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person-fill me-1"></i> Nombre:</label>
                            <input type="text" name="nombre" class="form-control" value="{{ $usuario->nombre }}" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person-fill me-1"></i> Apellido:</label>
                            <input type="text" name="apellido" class="form-control" value="{{ $usuario->apellido }}" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-envelope-fill me-1"></i> Email:</label>
                            <input type="email" name="email" class="form-control" value="{{ $usuario->email }}" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-upc-scan me-1"></i> Código:</label>
                            <input type="text" name="codigo" class="form-control" value="{{ $usuario->codigo }}" required maxlength="20">
                        </div>
                    </div>

                    <!-- Segunda columna -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-toggle-on me-1"></i> Estado:</label>
                            <select name="estado" class="form-select">
                                <option value="Activo" {{ $usuario->estado == 'Activo' ? 'selected' : '' }}>Activo</option>
                                <option value="Inactivo" {{ $usuario->estado == 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3 p-3 rounded-3" style="background:#f7f9fc;">
                            <label class="form-label"><i class="bi bi-bar-chart-line-fill me-1"></i> Nivelación de carga:</label>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       id="participa_nivelacion" name="participa_nivelacion" value="1"
                                       {{ $usuario->participa_nivelacion ? 'checked' : '' }}>
                                <label class="form-check-label" for="participa_nivelacion">
                                    Incluir en redistribución de tareas por IA
                                </label>
                            </div>
                            <small class="text-muted">Activa esto solo para asesores contables. Los administradores y usuarios del sistema deben quedar desactivados.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person-badge-fill me-1"></i> Roles:</label>
                            <select name="roles[]" class="form-select" multiple>
                                @foreach($roles as $role)
                                    <option value="{{ $role }}" {{ in_array($role, $userRole) ? 'selected' : '' }}>
                                        {{ $role }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <!-- Campo de Contraseña -->
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-lock-fill me-1"></i> Nueva Contraseña:</label>
                            <input type="password" name="password" class="form-control" placeholder="Dejar en blanco para no cambiar">
                            <small class="form-text text-muted">
                                En caso de cambiar la contraseña debe tener al menos 8 caracteres y contener:
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos una letra mayúscula (A-Z)</li>
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos un número (0-9)</li>
                                    <li><i class="fas fa-check-circle text-success"></i> Al menos un carácter especial (@$!%*?&.)</li>
                                    <li><i class="fas fa-times-circle text-danger"></i> No puede contener espacios ni estos caracteres: ' " = ; ` & | < > ^ ( ) { } [ ]</li>
                                </ul>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> Actualizar
            </button>
            <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary px-4">
                <i class="bi bi-arrow-left me-1"></i> Regresar
            </a>
        </div>
    </form>
</div>
@endsection
