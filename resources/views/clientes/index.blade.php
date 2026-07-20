@extends('layouts.app')

@section('content')
<div class="container-fluid cli-page py-2">

<style>
.cli-page{ --cli-line:#e6ebf2; }
.cli-page .cli-grad{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.cli-page .cli-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.cli-page .cli-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.cli-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.5rem 1rem; white-space:nowrap; transition:background .15s ease; }
.cli-page .btn-hero:hover{ background:rgba(255,255,255,.28); color:#fff; }
.cli-page .cli-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.cli-page .cli-filter-label{ font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#7a869c; font-weight:600; }
.cli-page .form-control:focus, .cli-page .form-select:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
.cli-page .btn-primary{ background:linear-gradient(135deg,#13317f,#2153b3); border:0; }
.cli-page .btn-primary:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); }
.cli-page .cli-table{ margin:0; }
.cli-page .cli-table thead th{ font-size:.74rem; text-transform:uppercase; letter-spacing:.4px; border:0; white-space:nowrap; }
.cli-page .cli-table tbody td{ vertical-align:middle; }
.cli-page .modal-content{ border:0; border-radius:14px; overflow:hidden; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="cli-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="cli-hero-ico me-3"><i class="bi bi-people-fill"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Lista de Clientes</h2>
                <small style="opacity:.82;"><i class="bi bi-person-rolodex me-1"></i> Cartera de clientes y su información</small>
            </div>
        </div>
        @can('crear-cliente')
        <a href="{{ route('clientes.create') }}" class="btn btn-hero">
            <i class="bi bi-person-add me-1"></i> Crear Nuevo Cliente
        </a>
        @endcan
    </div>

    {{-- ===== FILTROS ===== --}}
    <div class="cli-card mb-4">
        <div class="card-body">
            <form action="{{ route('clientes.index') }}" method="GET">
                <div class="row g-3 align-items-end">

            <!-- Filtro por asesor solo para administrador -->

            @can('ver-todos-clientes')
            <div class="col-md-4">
                <label class="form-label" for="asesor_id">Filtrar por asesor:</label>
                <div class="input-group">
                    <select name="asesor_id" id="asesor_id" class="form-select">
                        <option value="">Todos los asesores</option>
                        @foreach($asesores as $asesor)
                            <option value="{{ $asesor->id }}" {{ request('asesor_id') == $asesor->id ? 'selected' : '' }}>
                                {{ $asesor->nombre }} {{ $asesor->apellido }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endcan

            <!-- Campo de búsqueda -->
            <div class="col-md-4">
                <label for="search" class="form-label">Buscar cliente:</label>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cédula o nombre" value="{{ request('search') }}">
                </div>
            </div>
            
            <!-- Filtro por régimen -->
            <div class="col-md-4">
                <label for="regimen" class="form-label">Filtrar por régimen:</label>
                <select name="regimen_id" id="regimen" class="form-select">
                    <option value="">Todos los regímenes</option>
                    @foreach($regimenes as $regimenOption)
                        <option value="{{ $regimenOption->id }}" {{ request('regimen_id') == $regimenOption->id ? 'selected' : '' }}>
                            {{ $regimenOption->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <!-- Botón de aplicar filtros -->
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel"></i> Aplicar
                </button>
            </div>
            
            <!-- Botón de limpiar -->
            <div class="col-md-2">
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle"></i> Limpiar
                </a>
            </div>
                </div>
            </form>
        </div>
    </div>

    <div class="cli-card">
        <div class="table-responsive">
            <table class="table table-hover cli-table align-middle">
                <thead>
                <tr>
                    <th><i class="bi bi-person"></i> Nombre</th>
                    <th><i class="bi bi-card-text"></i> Cédula</th>
                    <th><i class="bi bi-bar-chart-fill"></i> Complejidad</th>
                    <th><i class="bi bi-telephone"></i> Teléfono</th>
                    <th><i class="bi bi-building"></i> Régimen</th>
                    <th><i class="bi bi-gear"></i> Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($clientes as $cliente)
                    <tr>
                        <td>{{ $cliente->nombre_cliente }}</td>
                        <td>{{ $cliente->cedula_cliente }}</td>
                        <td>
                            @php
                                $c = $cliente->complejidad_calculada;
                                $colores = [1=>'#ffe8d6',2=>'#fdc99a',3=>'#fb923c',4=>'#ea580c',5=>'#9a3412'];
                                $labels  = [1=>'Muy baja',2=>'Baja',3=>'Media',4=>'Alta',5=>'Muy alta'];
                            @endphp
                            @if($c)
                                <div style="width:100px">
                                    <div class="progress" style="height:10px;border-radius:6px;background:#f1f1f1" title="{{ $c }} – {{ $labels[$c] }}">
                                        <div class="progress-bar" role="progressbar"
                                             style="width:{{ $c * 20 }}%;background:{{ $colores[$c] }};border-radius:6px"
                                             aria-valuenow="{{ $c }}" aria-valuemin="0" aria-valuemax="5"></div>
                                    </div>
                                    <small style="color:{{ in_array($c,[1,2]) ? '#7c3d12' : ($c==3 ? '#fb923c' : '#9a3412') }};font-size:0.7rem">
                                        {{ $c }} – {{ $labels[$c] }}
                                    </small>
                                </div>
                            @else
                                <small class="text-muted">Sin asignar</small>
                            @endif
                        </td>
                        <td>{{ $cliente->telefono_cliente }}</td>
                        <td>{{ $cliente->regimen ? $cliente->regimen->nombre : 'Sin Régimen' }}</td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('clientes.show', $cliente->id_clientes) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> 
                                </a>
                                @can('editar-cliente')
                                    <a href="{{ route('clientes.edit', $cliente->id_clientes) }}" class="btn btn-outline-info btn-sm">
                                        <i class="bi bi-pencil"></i> 
                                    </a>
                                @endcan
                                @can('borrar-cliente')
                                <form action="{{ route('clientes.destroy', $cliente->id_clientes) }}" method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(event, this)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                @endcan
                                @can('crear-obligacion')
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrearObligacion{{ $cliente->id_clientes }}" title="Crear obligación">
                                    <i class="bi bi-calendar-plus"></i>
                                </button>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Crear Obligación -->
                    @can('crear-obligacion')
                    <div class="modal fade" id="modalCrearObligacion{{ $cliente->id_clientes }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header cli-grad text-white border-0">
                                    <h5 class="modal-title">
                                        <i class="bi bi-calendar-plus"></i> Nueva Obligación - {{ $cliente->nombre_cliente }}
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('clientes.obligacion.store', $cliente->id_clientes) }}" method="POST">
                                    @csrf
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <p class="mb-1"><strong>Cliente:</strong> {{ $cliente->nombre_cliente }}</p>
                                            <p class="mb-0"><strong>Régimen:</strong>
                                                <span class="badge bg-secondary">{{ $cliente->regimen ? $cliente->regimen->nombre : 'Sin Régimen' }}</span>
                                            </p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Servicio del Catálogo <span class="text-danger">*</span></label>
                                            <select name="catalogo_servicio_id" class="form-select select-catalogo-servicio"
                                                    style="width:100%" required>
                                                <option value="">-- Cargando servicios... --</option>
                                            </select>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-semibold">Periodicidad <span class="text-danger">*</span></label>
                                                <select name="periodicidad" class="form-select" required>
                                                    <option value="">-- Seleccionar --</option>
                                                    <option value="mensual">Mensual</option>
                                                    <option value="anual">Anual</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-semibold">Día de Vencimiento <span class="text-danger">*</span></label>
                                                <input type="number" name="dia_vencimiento" class="form-control" min="1" max="28" placeholder="1-28" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Crear Obligación</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endcan
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="card-footer d-flex justify-content-center py-3" style="background:#f7f9fc;border-top:1px solid var(--cli-line);">
            {{ $clientes->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection

@section('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var catalogoCargado = false;
var catalogoOpciones = '';

$('.select-catalogo-servicio').each(function() {
    var $select = $(this);
    var $modal = $select.closest('.modal');

    $modal.on('shown.bs.modal', function() {
        if ($select.hasClass('select2-hidden-accessible')) return;

        if (catalogoCargado) {
            $select.html(catalogoOpciones);
            $select.select2({
                theme: 'bootstrap-5',
                placeholder: '-- Buscar servicio --',
                allowClear: true,
                dropdownParent: $modal
            });
            return;
        }

        $.getJSON('/api/catalogo-servicios', function(servicios) {
            catalogoOpciones = '<option value="">-- Buscar servicio --</option>';
            servicios.forEach(function(s) {
                catalogoOpciones += '<option value="' + s.id + '">' + s.codigo + ' - ' + s.nombre + '</option>';
            });
            catalogoCargado = true;
            $select.html(catalogoOpciones);
            $select.select2({
                theme: 'bootstrap-5',
                placeholder: '-- Buscar servicio --',
                allowClear: true,
                dropdownParent: $modal
            });
        }).fail(function() {
            $select.html('<option value="">-- Error al cargar servicios --</option>');
        });
    });
});
</script>
@endsection