{{-- resources/views/roles/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container-fluid adm-page py-2">

<style>
.adm-page .adm-grad{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.adm-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.5rem 1rem; white-space:nowrap; transition:background .15s ease; }
.adm-page .btn-hero:hover{ background:rgba(255,255,255,.28); color:#fff; }
.adm-page .adm-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.adm-page .adm-table{ margin:0; }
.adm-page .adm-table thead th{ font-size:.74rem; text-transform:uppercase; letter-spacing:.4px; border:0; }
.adm-page .adm-table tbody td{ vertical-align:middle; }
.adm-page .btn-primary{ background:linear-gradient(135deg,#13317f,#2153b3); border:0; }
.adm-page .btn-primary:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-person-gear"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Gestión de Roles</h2>
                <small style="opacity:.82;"><i class="bi bi-shield-lock me-1"></i> Define los perfiles de acceso y sus permisos</small>
            </div>
        </div>
        @can('crear-rol')
        <a href="{{ route('roles.create') }}" class="btn btn-hero">
            <i class="bi bi-plus-circle me-1"></i> Crear Nuevo Rol
        </a>
        @endcan
    </div>

    {{-- ===== TABLA ===== --}}
    <div class="adm-card mb-4">
        <div class="table-responsive">
            <table class="table table-hover adm-table align-middle">
                <thead>
                    <tr>
                        <th><i class="bi bi-person-badge me-1"></i> Nombre</th>
                        <th class="text-end"><i class="bi bi-tools me-1"></i> Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr>
                            <td class="fw-semibold">
                                <span class="badge rounded-pill px-3 py-2" style="background:#eef3fc;color:#2153b3;">
                                    <i class="bi bi-shield-fill me-1"></i>{{ $role->name }}
                                </span>
                            </td>
                            <td class="text-end">
                                @can('editar-rol')
                                    <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-outline-info btn-sm" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('borrar-rol')
                                    <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(event, this)" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center">
        {{ $roles->links() }}
    </div>
</div>
@endsection
