@extends('layouts.app')

@section('content')
<div class="container-fluid adm-page py-2">

<style>
.adm-page .adm-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.adm-page .adm-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.adm-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.5rem 1rem; white-space:nowrap; transition:background .15s ease; }
.adm-page .btn-hero:hover{ background:rgba(255,255,255,.28); color:#fff; }
.adm-page .adm-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.adm-page .adm-table{ margin:0; }
.adm-page .adm-table thead th{ font-size:.74rem; text-transform:uppercase; letter-spacing:.4px; border:0; white-space:nowrap; }
.adm-page .adm-table tbody td{ vertical-align:middle; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="adm-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="adm-hero-ico me-3"><i class="bi bi-people-fill"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Lista de Usuarios</h2>
                <small style="opacity:.82;"><i class="bi bi-person-badge me-1"></i> Equipo, accesos y roles del sistema</small>
            </div>
        </div>
        @can('crear-usuario')
        <a href="{{ route('usuarios.create') }}" class="btn btn-hero">
            <i class="bi bi-plus-circle me-1"></i> Crear Usuario
        </a>
        @endcan
    </div>

    {{-- ===== TABLA ===== --}}
    <div class="adm-card mb-4">
        <div class="table-responsive">
            <table class="table table-hover adm-table align-middle">
                <thead>
                    <tr>
                        <th><i class="bi bi-person me-1"></i> Nombre</th>
                        <th><i class="bi bi-envelope me-1"></i> Email</th>
                        <th><i class="bi bi-upc me-1"></i> Código</th>
                        <th class="text-center"><i class="bi bi-info-circle me-1"></i> Estado</th>
                        <th><i class="bi bi-shield me-1"></i> Rol(es)</th>
                        <th class="text-center"><i class="bi bi-gear me-1"></i> Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usuarios as $usuario)
                        <tr>
                            <td class="fw-semibold">{{ $usuario->nombre }} {{ $usuario->apellido }}</td>
                            <td class="small text-muted">{{ $usuario->email }}</td>
                            <td class="small">{{ $usuario->codigo }}</td>
                            <td class="text-center">
                                @if($usuario->estado == 'Activo')
                                    <span class="badge rounded-pill px-3 py-2" style="background:#e6f4ea;color:#2b8a3e;"><i class="bi bi-check-circle me-1"></i>Activo</span>
                                @else
                                    <span class="badge rounded-pill px-3 py-2" style="background:#ffe3e3;color:#c92a2a;"><i class="bi bi-x-circle me-1"></i>{{ $usuario->estado }}</span>
                                @endif
                            </td>
                            <td>
                                @foreach($usuario->roles as $role)
                                    <span class="badge rounded-pill mb-1" style="background:#e7f1ff;color:#13569d;"><i class="bi bi-shield-fill me-1"></i>{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    @can('editar-usuario')
                                        <a href="{{ route('usuarios.edit', $usuario->id) }}" class="btn btn-outline-info btn-sm" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    @can('borrar-usuario')
                                    <form action="{{ route('usuarios.destroy', $usuario->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(event, this)" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center">
        {{ $usuarios->links() }}
    </div>
</div>

<script>
    function confirmDelete(event, button) {
        event.preventDefault();
        if (confirm('¿Estás seguro de que deseas eliminar este usuario?')) {
            button.closest('form').submit();
        }
    }
</script>
@endsection
