{{-- resources/views/roles/editar.blade.php --}}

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
.adm-page .form-control:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
.adm-page .perm-grid{ max-height:340px; overflow-y:auto; background:#f7f9fc; border-radius:12px; padding:.75rem; }
.adm-page .perm-item{ background:#fff; border:1px solid #e6ebf2; border-radius:10px; padding:.5rem .7rem; transition:border-color .12s ease, background .12s ease; }
.adm-page .perm-item:hover{ border-color:#3a74d6; }
.adm-page .perm-item:has(.form-check-input:checked){ border-color:#2153b3; background:#eef3fc; }
.adm-page .form-check-input:checked{ background-color:#2153b3; border-color:#2153b3; }
.adm-page .btn-success{ background:linear-gradient(135deg,#1b5e43,#2f8f63); border:0; }
.adm-page .btn-success:hover{ background:linear-gradient(135deg,#164d37,#277a53); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-shield-lock"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Editar Rol</h2>
                <small style="opacity:.82;"><i class="bi bi-pencil-square me-1"></i> {{ $role->name }}</small>
            </div>
        </div>
        <a href="{{ route('roles.index') }}" class="btn btn-hero"><i class="bi bi-arrow-left me-1"></i> Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 shadow-sm">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> ¡Error!</strong> Por favor revisa los campos obligatorios.
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('roles.update', $role->id) }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="adm-card mb-4">
            <div class="adm-head"><i class="bi bi-tag-fill"></i><h5>Datos del Rol</h5></div>
            <div class="card-body">
                <label for="name" class="form-label fw-semibold">Nombre del Rol</label>
                <input type="text" name="name" id="name" value="{{ $role->name }}" class="form-control" placeholder="Ejemplo: Administrador">
            </div>
        </div>

        <div class="adm-card mb-4">
            <div class="adm-head"><i class="bi bi-key-fill"></i><h5>Permisos</h5></div>
            <div class="card-body">
                <div class="perm-grid">
                    <div class="row g-2">
                        @foreach($permission as $value)
                            <div class="col-md-4 col-sm-6">
                                <label class="perm-item d-flex align-items-center gap-2 mb-0">
                                    <input type="checkbox" name="permission[]" value="{{ $value->id }}" class="form-check-input mt-0"
                                        {{ in_array($value->id, $rolePermissions) ? 'checked' : '' }}>
                                    <span style="font-size:.85rem;">{{ $value->name }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success px-4">
                <i class="bi bi-save me-1"></i> Actualizar
            </button>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
        </div>
    </form>
</div>
@endsection
