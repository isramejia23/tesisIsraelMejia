@extends('layouts.app')

@section('content')
<div class="container-fluid tar-page py-2">

<style>
.tar-page{ --tar-line:#e6ebf2; }
.tar-page .g-blue{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.tar-page .tar-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between;
    align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); }
.tar-page .tar-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center;
    font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.tar-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px;
    font-weight:600; padding:.5rem 1rem; transition:background .15s ease; white-space:nowrap; }
.tar-page .btn-hero:hover{ background:rgba(255,255,255,.28); color:#fff; }
.tar-page .tar-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.tar-page .tar-filter-label{ font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:#7a869c; font-weight:600; margin-bottom:.25rem; }
.tar-page .form-control:focus, .tar-page .form-select:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
.tar-page .btn-tar{ background:linear-gradient(135deg,#13317f,#2153b3); color:#fff; border:0; border-radius:10px; font-weight:600; }
.tar-page .btn-tar:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); color:#fff; }
.tar-page .tar-table{ margin:0; }
.tar-page .tar-table thead th{ font-size:.74rem; text-transform:uppercase; letter-spacing:.4px; border:0; white-space:nowrap; }
.tar-page .tar-table tbody td{ vertical-align:middle; }
.tar-page .tar-table tbody tr{ transition:background .12s ease; }
.tar-page .tar-actions{ display:flex; gap:.3rem; flex-wrap:wrap; }
.tar-page .tar-actions .btn{ border-radius:9px; }
.tar-page .modal-head-grad{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); color:#fff; border:0; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="tar-hero g-blue mb-4">
        <div class="d-flex align-items-center">
            <span class="tar-hero-ico me-3"><i class="bi bi-list-task"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Lista de Trabajos</h2>
                <small style="opacity:.82;"><i class="bi bi-clipboard-data me-1"></i> Gestión y seguimiento de tareas facturadas</small>
            </div>
        </div>
        <a href="{{ route('tareas.create') }}" class="btn btn-hero">
            <i class="bi bi-file-earmark-plus me-1"></i> Crear Nueva Tarea
        </a>
    </div>

    {{-- ===== FILTROS ===== --}}
    <div class="tar-card mb-4">
        <div class="card-body">
            <form action="{{ route('tareas.index') }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <div class="tar-filter-label"><i class="bi bi-search me-1"></i> Búsqueda</div>
                        <input type="text" name="search" class="form-control" placeholder="Cédula, nombre de cliente o nombre de tarea" value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <div class="tar-filter-label"><i class="bi bi-flag me-1"></i> Estado</div>
                        <select name="filter" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="Pendiente" {{ ($filters['filter'] ?? '') == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="En Proceso" {{ ($filters['filter'] ?? '') == 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                            <option value="Cumplida" {{ ($filters['filter'] ?? '') == 'Cumplida' ? 'selected' : '' }}>Cumplida</option>
                            <option value="Anulada" {{ ($filters['filter'] ?? '') == 'Anulada' ? 'selected' : '' }}>Anulada</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <div class="tar-filter-label"><i class="bi bi-calendar3 me-1"></i> Mes</div>
                        <select name="month" class="form-select">
                            <option value="">Todos los meses</option>
                            @for ($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ ($filters['month'] ?? '') == $i ? 'selected' : '' }}>
                                    {{ ucfirst(\Carbon\Carbon::create(null, $i)->translatedFormat('F')) }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-2">
                        <div class="tar-filter-label"><i class="bi bi-calendar-range me-1"></i> Año</div>
                        <select name="year" class="form-select">
                            <option value="">Todos los años</option>
                            @for ($i = date('Y'); $i >= 2020; $i--)
                                <option value="{{ $i }}" {{ ($filters['year'] ?? '') == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-9 col-9">
                        <button type="submit" class="btn btn-tar w-100">
                            <i class="bi bi-funnel me-1"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-md-3 col-3">
                        <a href="{{ route('tareas.index') }}" class="btn btn-outline-secondary w-100" title="Reiniciar filtros">
                            <i class="bi bi-arrow-counterclockwise"></i> <span class="d-none d-md-inline">Reiniciar</span>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== TABLA ===== --}}
    <div class="tar-card">
        <div class="table-responsive">
            <table class="table table-hover tar-table align-middle">
                <thead>
                    <tr>
                        <th><i class="bi bi-card-text me-1"></i> Cédula / RUC</th>
                        <th><i class="bi bi-person me-1"></i> Cliente</th>
                        <th><i class="bi bi-journal-medical me-1"></i> Trabajo</th>
                        <th><i class="bi bi-receipt me-1"></i> N° Factura</th>
                        <th><i class="bi bi-flag me-1"></i> Estado</th>
                        <th><i class="bi bi-cash-coin me-1"></i> Fecha facturada</th>
                        <th class="text-center"><i class="bi bi-gear me-1"></i> Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tareas as $tarea)
                    @php
                        $estCfg = [
                            'Pendiente'  => ['#ffe3e3', '#c92a2a', 'bi-hourglass-split'],
                            'En Proceso' => ['#fff3bf', '#9c6b08', 'bi-gear-wide-connected'],
                            'Cumplida'   => ['#e6f4ea', '#2b8a3e', 'bi-check-circle'],
                            'Anulada'    => ['#eef1f6', '#5a6b85', 'bi-x-circle'],
                        ];
                        $ec = $estCfg[$tarea->estado] ?? ['#eef1f6', '#5a6b85', 'bi-flag'];
                    @endphp
                    <tr class="tarea-row" data-estado="{{ $tarea->estado }}">
                        <td class="small">{{ optional($tarea->cliente)->cedula_cliente ?? 'N/A' }}</td>
                        <td class="fw-semibold small">{{ optional($tarea->cliente)->nombre_cliente ?? 'N/A' }}</td>
                        <td class="small">{{ $tarea->nombre }}</td>
                        <td class="small text-muted">{{ $tarea->numero_factura }}</td>
                        <td>
                            <span class="badge rounded-pill px-3 py-2" style="background:{{ $ec[0] }};color:{{ $ec[1] }};font-weight:600;">
                                <i class="bi {{ $ec[2] }} me-1"></i>{{ $tarea->estado }}
                            </span>
                        </td>
                        <td class="small">@formatoFecha($tarea->fecha_facturada)</td>
                        <td>
                            <div class="tar-actions justify-content-center">
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#detalleTareaModal{{ $tarea->id_tareas }}" title="Ver detalles">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @can('actualizar-estado-tarea')
                                    @if(!in_array($tarea->estado, ['Cumplida', 'Anulada']))
                                        <button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $tarea->id_tareas }}" title="Actualizar estado">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif
                                @endcan

                                @can('editar-tarea')
                                    <a href="{{ route('tareas.edit', [
                                        'tarea' => $tarea->id_tareas,
                                        'filter' => request('filter'),
                                        'search' => request('search'),
                                        'month' => request('month'),
                                        'year' => request('year'),
                                        'page' => request('page')
                                    ]) }}" class="btn btn-outline-info btn-sm" title="Editar tarea">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan

                                @can('borrar-tarea')
                                    <form action="{{ route('tareas.destroy', $tarea->id_tareas) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(event, this)" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan

                                @can('transferir-tarea')
                                    <a href="{{ route('tareas.formTransferir', $tarea->id_tareas) }}" class="btn btn-outline-primary btn-sm" title="Transferir tarea">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <!-- Modal de Detalles -->
                    <div class="modal fade" id="detalleTareaModal{{ $tarea->id_tareas }}" tabindex="-1" aria-labelledby="detalleTareaModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content border-0" style="border-radius:14px;overflow:hidden;">
                                <div class="modal-header modal-head-grad">
                                    <h5 class="modal-title"><i class="bi bi-clipboard-data me-2"></i>Detalles de la Tarea</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Cliente:</strong> {{ optional($tarea->cliente)->nombre_cliente ?? 'Sin cliente' }}</p>
                                            <p><strong>Descripción:</strong> {{ $tarea->nombre }}</p>
                                            <p><strong>Fecha Facturada:</strong> @formatoFecha($tarea->fecha_facturada)</p>
                                            <p><strong>Fecha Cumplida:</strong>
                                                @if($tarea->fecha_cumplida)
                                                    <i class="bi bi-check-circle text-success"></i> @formatoFecha($tarea->fecha_cumplida)
                                                @else
                                                    <i class="bi bi-clock text-muted"></i> <span class="text-muted">Pendiente</span>
                                                @endif
                                            </p>
                                            <p><strong>Observaciones:</strong> {{ $tarea->observacion ?? 'Sin observaciones' }}</p>
                                            <div class="mb-3">
                                                <strong><i class="bi bi-paperclip"></i> Archivo:</strong>
                                                <p class="mb-0">
                                                    @if ($tarea->archivo)
                                                        <a href="{{ asset('storage/' . $tarea->archivo) }}" target="_blank" class="text-primary">
                                                            <i class="bi bi-file-earmark"></i> Ver Archivo
                                                        </a>
                                                    @else
                                                        <span class="text-muted">No hay archivo adjunto</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Estado:</strong>
                                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $ec[0] }};color:{{ $ec[1] }};font-weight:600;">
                                                    <i class="bi {{ $ec[2] }} me-1"></i>{{ $tarea->estado }}
                                                </span>
                                            </p>
                                            <p><strong>Cantidad:</strong> {{ $tarea->cantidad }}</p>
                                            <p><strong>Precio Unitario:</strong> {{ $tarea->precio_unitario }}</p>
                                            <p><strong>Total:</strong> {{ $tarea->total }}</p>
                                            <p><strong>Asesor:</strong>
                                                @if ($tarea->usuario)
                                                    {{ $tarea->usuario->nombre }} {{ $tarea->usuario->apellido }}
                                                    @if ($tarea->transferida_de)
                                                        <small class="text-muted">(transferida de {{ $tarea->transferidaDe->nombre ?? '' }} {{ $tarea->transferidaDe->apellido ?? '' }})</small>
                                                    @endif
                                                @else
                                                    No asignado
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal para editar el estado -->
                    <div class="modal fade" id="editModal{{ $tarea->id_tareas }}" tabindex="-1" aria-labelledby="editModalLabel{{ $tarea->id_tareas }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content border-0" style="border-radius:14px;overflow:hidden;">
                                <div class="modal-header modal-head-grad">
                                    <h5 class="modal-title" id="editModalLabel{{ $tarea->id_tareas }}">
                                        <i class="bi bi-pencil-square me-2"></i> {{ $tarea->nombre }}
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form id="formEditar{{ $tarea->id_tareas }}" action="{{ route('tareas.updateEstado', $tarea->id_tareas) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')

                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-person-circle"></i> Cliente:</label>
                                                <span class="form-control-static d-block">{{ optional($tarea->cliente)->nombre_cliente ?? 'N/A' }}</span>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-card-text"></i> Nombre de la Tarea:</label>
                                                <span class="form-control-static d-block">{{ old('nombre', $tarea->nombre) }}</span>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-receipt"></i> Número de Factura:</label>
                                                <span class="form-control-static d-block">{{ old('numero_factura', $tarea->numero_factura) }}</span>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-cash-coin"></i> Total:</label>
                                                <span class="form-control-static d-block">${{ old('total', $tarea->total) }}</span>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-info-circle"></i> Estado:</label>
                                                <select name="estado" id="estado{{ $tarea->id_tareas }}" class="form-select estado" required>
                                                    <option value="Cumplida" {{ $tarea->estado == 'Cumplida' ? 'selected' : '' }}>Cumplida</option>
                                                    <option value="En Proceso" {{ $tarea->estado == 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                                                    <option value="Pendiente" {{ $tarea->estado == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                                    <option value="Anulada" {{ $tarea->estado == 'Anulada' ? 'selected' : '' }}>Anulada</option>
                                                </select>
                                            </div>


                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-calendar-check"></i> Fecha Cumplida:</label>
                                                <input type="date" name="fecha_cumplida" id="fecha_cumplida{{ $tarea->id_tareas }}" class="form-control" min="{{ \Carbon\Carbon::today()->toDateString() }}">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label for="archivo" class="form-label"><i class="bi bi-paperclip"></i> Archivo</label>
                                                <input type="file" class="form-control form-control-sm" name="archivo" id="archivo">
                                                <div class="form-text">Formatos aceptados: PDF, Word, JPG, PNG, XLS (Max 5MB)</div>

                                                @if ($tarea->archivo)
                                                    <div class="mt-2">
                                                        <label>Archivo Actual:</label>
                                                        <a href="{{ asset('storage/' . $tarea->archivo) }}" target="_blank" class="d-block text-primary">
                                                            <i class="bi bi-file-earmark"></i> Ver Archivo
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="col-12 mb-3">
                                                <label for="observacion" class="form-label"><strong>Observación</strong></label>
                                                <textarea name="observacion" class="form-control">{{ old('observacion', $tarea->observacion) }}</textarea>
                                            </div>

                                            <!-- Necesario para mantener en la misma pagina y con los filtros -->
                                            <input type="hidden" name="filter" value="{{ request('filter') }}">
                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                            <input type="hidden" name="month" value="{{ request('month') }}">
                                            <input type="hidden" name="year" value="{{ request('year') }}">
                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                            <i class="bi bi-x-circle"></i> Cerrar
                                        </button>
                                        <button type="submit" class="btn btn-tar px-3">
                                            <i class="bi bi-save"></i> Actualizar Estado
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-center py-3" style="background:#f7f9fc;border-top:1px solid var(--tar-line);">
            {{ $tareas->appends(['filter' => request('filter')])->links() }}
        </div>
    </div>

</div>
@endsection
