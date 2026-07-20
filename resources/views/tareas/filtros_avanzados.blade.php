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
            <span class="tar-hero-ico me-3"><i class="bi bi-clipboard-data"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Reportes</h2>
                <small style="opacity:.82;"><i class="bi bi-funnel me-1"></i> Filtros avanzados y exportación de tareas</small>
            </div>
        </div>
    </div>

    {{-- ===== FILTROS ===== --}}
    <div class="tar-card mb-4">
        <div class="card-body">
            <form action="{{ route('tareas.filtros_avanzados') }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <div class="tar-filter-label"><i class="bi bi-calendar-event me-1"></i> Facturación desde</div>
                        <input type="date" name="fecha_desde" id="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
                    </div>

                    <div class="col-md-3">
                        <div class="tar-filter-label"><i class="bi bi-calendar-event me-1"></i> Facturación hasta</div>
                        <input type="date" name="fecha_hasta" id="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
                    </div>

                    <div class="col-md-3">
                        <div class="tar-filter-label"><i class="bi bi-person-badge me-1"></i> Asesor</div>
                        <select name="asesor_id" id="asesor_id" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($asesores as $asesor)
                                <option value="{{ $asesor->id }}" {{ request('asesor_id') == $asesor->id ? 'selected' : '' }}>
                                    {{ $asesor->nombre }} {{ $asesor->apellido }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <div class="tar-filter-label"><i class="bi bi-flag me-1"></i> Estado</div>
                        <select name="estado" id="estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="Pendiente" {{ request('estado') == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="Cumplida" {{ request('estado') == 'Cumplida' ? 'selected' : '' }}>Cumplida</option>
                            <option value="Anulada" {{ request('estado') == 'Anulada' ? 'selected' : '' }}>Anulada</option>
                            <option value="En Proceso" {{ request('estado') == 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                        </select>
                    </div>
                </div>

                <hr class="my-3" style="border-color:var(--tar-line);">

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button type="submit" class="btn btn-tar px-3">
                        <i class="bi bi-funnel me-1"></i> Aplicar Filtros
                    </button>
                    <a href="{{ route('tareas.filtros_avanzados') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Restablecer
                    </a>

                    <span class="ms-md-auto text-muted small d-flex align-items-center"><i class="bi bi-download me-1"></i> Exportar:</span>
                {{--
                    Reporte PDF SImple

                    <a href="{{ route('tareas.reporte', request()->query()) }}" target="_blank" class="btn btn-success">
                        <i class="bi bi-printer"></i> Imprimir Reporte
                    </a>

                    Reporte PDF Agrupado

                    <a href="{{ route('tareas.reporte_agrupado', request()->query()) }}" target="_blank" class="btn btn-success">
                        <i class="bi bi-printer"></i> Imprimir Reporte por Asesor
                    </a>
                --}}
                    <a href="{{ route('reporte.tareas.excel', [
                        'fecha_desde' => request('fecha_desde'),
                        'fecha_hasta' => request('fecha_hasta'),
                        'estado' => request('estado')
                        ]) }}" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Por Asesor
                    </a>

                    <a href="{{ route('tareas.excelConPagos', [
                            'fecha_desde' => request('fecha_desde'),
                            'fecha_hasta' => request('fecha_hasta'),
                            'estado' => request('estado'),
                        ]) }}"
                    class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Por Fecha Facturación
                    </a>

                    <a href="{{ route('tareas.exportarPorFechaCumplida', request()->query()) }}"
                        class="btn btn-outline-success btn-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Por Fecha Cumplida
                    </a>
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
                        <th><i class="bi bi-person me-1"></i> Cliente</th>
                        <th><i class="bi bi-journal-medical me-1"></i> Descripción</th>
                        <th><i class="bi bi-receipt me-1"></i> N° Factura</th>
                        <th><i class="bi bi-calendar-event me-1"></i> Fecha Facturada</th>
                        <th><i class="bi bi-calendar-check me-1"></i> Fecha Cumplida</th>
                        <th><i class="bi bi-flag me-1"></i> Estado</th>
                        <th><i class="bi bi-cash-coin me-1"></i> Total</th>
                        <th><i class="bi bi-person-badge-fill me-1"></i> Asesor</th>
                        <th class="text-center"><i class="bi bi-gear me-1"></i> Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tareas as $tarea)
                    @php
                        $estCfg = [
                            'Pendiente'  => ['#ffe3e3', '#c92a2a', 'bi-hourglass-split'],
                            'En Proceso' => ['#fff3bf', '#9c6b08', 'bi-gear-wide-connected'],
                            'Cumplida'   => ['#e6f4ea', '#2b8a3e', 'bi-check-circle'],
                            'Anulada'    => ['#eef1f6', '#5a6b85', 'bi-x-circle'],
                        ];
                        $ec = $estCfg[$tarea->estado] ?? ['#eef1f6', '#5a6b85', 'bi-flag'];
                    @endphp
                        <tr>
                            <td class="fw-semibold small">{{ optional($tarea->cliente)->nombre_cliente ?? 'Sin cliente' }}</td>
                            <td class="small">{{ $tarea->nombre }}</td>
                            <td class="small text-muted">{{ $tarea->numero_factura }}</td>
                            <td class="small">@formatoFecha($tarea->fecha_facturada)</td>
                            <td class="small">
                                @if($tarea->fecha_cumplida)
                                    @formatoFecha($tarea->fecha_cumplida)
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $ec[0] }};color:{{ $ec[1] }};font-weight:600;">
                                    <i class="bi {{ $ec[2] }} me-1"></i>{{ $tarea->estado }}
                                </span>
                            </td>
                            <td class="small fw-semibold">{{ number_format($tarea->total, 2) }}</td>
                            <td class="small">
                                @if ($tarea->usuario)
                                    {{ $tarea->usuario->nombre }} {{ $tarea->usuario->apellido }}
                                    @if ($tarea->transferida_de)
                                        <small class="text-muted">(Transferido)</small>
                                    @endif
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td>
                                <div class="tar-actions justify-content-center">
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#detalleTareaModal{{ $tarea->id_tareas }}" title="Ver detalles">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @can('actualizar-estado-tarea')
                                        @if(!in_array($tarea->estado, ['Cumplida', 'Anulada']))
                                            <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $tarea->id_tareas }}" title="Actualizar estado">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        @endif
                                    @endcan
                                    @can('editar-tarea')
                                        <a href="{{ route('tareas.edit', $tarea->id_tareas) }}" class="btn btn-outline-info btn-sm" title="Editar tarea">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    @can('transferir-tarea')
                                        <a href="{{ route('tareas.formTransferir', $tarea->id_tareas) }}" class="btn btn-outline-primary btn-sm" title="Transferir tarea">
                                            <i class="bi bi-arrow-left-right"></i>
                                        </a>
                                    @endcan
                                    @can('borrar-tarea')
                                        <form action="{{ route('tareas.destroy', $tarea->id_tareas) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('¿Estás seguro?')" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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
                                                    {{ $tarea->usuario->nombre }} {{ $tarea->usuario->apellido }} (por transferencia)
                                                @elseif (optional($tarea->cliente)->usuario)
                                                    {{ $tarea->cliente->usuario->nombre }} {{ $tarea->cliente->usuario->apellido }} (dueño del cliente)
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

                        <!-- Modal para actualizar estado -->
                        <div class="modal fade" id="editModal{{ $tarea->id_tareas }}" tabindex="-1" aria-labelledby="editModalLabel{{ $tarea->id_tareas }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content border-0" style="border-radius:14px;overflow:hidden;">
                                <div class="modal-header modal-head-grad">
                                    <h5 class="modal-title" id="editModalLabel{{ $tarea->id_tareas }}"><i class="bi bi-pencil-square me-2"></i>{{ $tarea->nombre }}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <form action="{{ route('tareas.updateEstado', $tarea->id_tareas) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-person-circle"></i> Cliente:</label>
                                                <span class="form-control-static d-block">{{ optional($tarea->cliente)->nombre_cliente ?? 'N/A' }}</span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-receipt"></i> Número de Factura:</label>
                                                <span class="form-control-static d-block">{{ $tarea->numero_factura }}</span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-info-circle"></i> Estado:</label>
                                                <select name="estado" class="form-select" required>
                                                    <option value="Cumplida" {{ $tarea->estado == 'Cumplida' ? 'selected' : '' }}>Cumplida</option>
                                                    <option value="En Proceso" {{ $tarea->estado == 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                                                    <option value="Pendiente" {{ $tarea->estado == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                                    <option value="Anulada" {{ $tarea->estado == 'Anulada' ? 'selected' : '' }}>Anulada</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-calendar-check"></i> Fecha Cumplida:</label>
                                                <input type="date" name="fecha_cumplida" class="form-control" min="{{ \Carbon\Carbon::today()->toDateString() }}">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-paperclip"></i> Archivo</label>
                                                <input type="file" class="form-control form-control-sm" name="archivo">
                                                @if ($tarea->archivo)
                                                    <div class="mt-2">
                                                        <a href="{{ asset('storage/' . $tarea->archivo) }}" target="_blank" class="d-block text-primary">
                                                            <i class="bi bi-file-earmark"></i> Ver Archivo Actual
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="col-12 mb-3">
                                                <label class="form-label"><strong>Observación</strong></label>
                                                <textarea name="observacion" class="form-control">{{ $tarea->observacion }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                        <button type="submit" class="btn btn-tar px-3"><i class="bi bi-save me-1"></i> Actualizar Estado</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4"><i class="bi bi-inbox fs-4 d-block mb-2"></i>No se encontraron tareas</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-center py-3" style="background:#f7f9fc;border-top:1px solid var(--tar-line);">
            {{ $tareas->links() }}
        </div>
    </div>
</div>
@endsection
