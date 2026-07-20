@extends('layouts.app')

@section('content')
<div class="container">
    <h2 class="mb-4"><i class="bi bi-receipt"></i> Lista de Facturas</h2>
    
    <div class="d-flex justify-content-between mb-4">
        @can('crear-factura')
        <a href="{{ route('facturas.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Crear Nueva Factura
        </a>
        @endcan
    </div>

    <!-- Filtros (tu código actual) -->
    <form action="{{ route('facturas.index') }}" method="GET" class="mb-4">
        <div class="row g-3 align-items-end">
            <!-- Campo de búsqueda -->
            <div class="col-md-4">
                <label for="search" class="form-label">Buscar factura o cliente:</label>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" 
                        placeholder="N° factura, nombre o cédula" value="{{ request('search') }}">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>

            <!-- Filtro por estado -->
            <div class="col-md-2">
                <label for="estado" class="form-label">Estado:</label>
                <select name="estado" id="estado" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    <option value="Pendiente" {{ request('estado') == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                    <option value="Parcial" {{ request('estado') == 'Parcial' ? 'selected' : '' }}>Parcial</option>
                    <option value="Pagado" {{ request('estado') == 'Pagado' ? 'selected' : '' }}>Pagado</option>
                </select>
            </div>

            <!-- ✅ Filtro por mes -->
            <div class="col-md-2">
                <label for="mes" class="form-label">Mes:</label>
                <select name="mes" id="mes" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ request('mes', date('n')) == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- ✅ Filtro por año -->
            <div class="col-md-2">
                <label for="anio" class="form-label">Año:</label>
                <select name="anio" id="anio" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    @foreach($aniosDisponibles as $anio)
                        <option value="{{ $anio }}" {{ request('anio', date('Y')) == $anio ? 'selected' : '' }}>{{ $anio }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Botón de limpiar -->
            <div class="col-md-2">
                <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle"></i> Limpiar
                </a>
            </div>
        </div>
    </form>


    <div class="table-responsive">
        <table class="table table-hover shadow-sm">
            <thead class="table-dark">
                <tr>
                    <th><i class="bi bi-hash"></i> N° Factura</th>
                    <th><i class="bi bi-calendar"></i> Fecha</th>
                    <th><i class="bi bi-person"></i> Cliente</th>
                    <th><i class="bi bi-card-text"></i> Cédula</th>
                    <th><i class="bi bi-currency-dollar"></i> Total</th>
                    <th><i class="bi bi-cash-coin"></i> Saldo</th>
                    <th><i class="bi bi-circle-fill"></i> Estado</th>
                    <th><i class="bi bi-gear"></i> Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($facturas as $factura)
                    <tr>
                        <td>{{ $factura->numero_factura }}</td>
                        <td>@formatoFecha($factura->fecha_factura)</td>
                        <td>{{ optional($factura->cliente)->nombre_cliente ?? 'N/A' }}</td>
                        <td>{{ optional($factura->cliente)->cedula_cliente ?? 'N/A' }}</td>
                        <td>${{ number_format($factura->total_factura, 2) }}</td>
                        <td>${{ number_format($factura->saldo_pendiente, 2) }}</td>
                        <td>
                            <span class="badge px-3 py-2 border rounded-pill 
                                @if($factura->estado_pago == 'Pagado') text-success border-success
                                @elseif($factura->estado_pago == 'Parcial') text-warning border-warning
                                @else text-danger border-danger
                                @endif">
                                {{ $factura->estado_pago }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                @can('ver-factura')
                                <!-- Botón para abrir el modal de detalles -->
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#detalleFacturaModal{{ $factura->id_facturas }}">
                                    <i class="bi bi-eye"></i> 
                                </button>
                                @endcan
                                
                                @can('editar-factura')
                                <a href="{{ route('facturas.edit', $factura->id_facturas) }}" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-pencil"></i> 
                                </a>
                                @endcan
                                
                                @can('borrar-factura')
                                <form action="{{ route('facturas.destroy', $factura->id_facturas) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(event, this)">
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
        
        <div class="d-flex justify-content-center mt-4">
            {{ $facturas->appends(request()->query())->links() }}
        </div>
    </div>
</div>

<!-- Modal para Detalles de Factura -->
@foreach($facturas as $factura)
@can('ver-factura')
<div class="modal fade" id="detalleFacturaModal{{ $factura->id_facturas }}" tabindex="-1" aria-labelledby="detalleFacturaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Detalles de Factura #{{ $factura->numero_factura }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p><strong>Cliente:</strong> {{ optional($factura->cliente)->nombre_cliente ?? 'N/A' }}</p>
                        <p><strong>Cédula:</strong> {{ optional($factura->cliente)->cedula_cliente ?? 'N/A' }}</p>
                        <p><strong>Fecha Factura:</strong> @formatoFecha($factura->fecha_factura) </p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Estado:</strong> 
                            <span class="badge 
                                @if($factura->estado_pago == 'Pagado') bg-success
                                @elseif($factura->estado_pago == 'Parcial') bg-warning
                                @else bg-danger
                                @endif">
                                {{ $factura->estado_pago }}
                            </span>
                        </p>
                        <p><strong>Total Factura:</strong> ${{ number_format($factura->total_factura, 2) }}</p>
                        <p><strong>Saldo Pendiente:</strong> ${{ number_format($factura->saldo_pendiente, 2) }}</p>
                    </div>
                </div>
                
                <h6 class="border-bottom pb-2">Tareas de la Factura</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th class="text-center">Cantidad</th>
                                <th class="text-end">Precio Unitario</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($factura->tarea as $tarea)
                                <tr>
                                    <td>{{ $tarea->nombre }}</td>
                                    <td class="text-center">{{ $tarea->cantidad }}</td>
                                    <td class="text-end">${{ number_format($tarea->precio_unitario, 2) }}</td>
                                    <td class="text-end">${{ number_format($tarea->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No hay tareas asociadas</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-group-divider">
                            <tr>
                                <th colspan="3" class="text-end">Total Factura:</th>
                                <th class="text-end">${{ number_format($factura->total_factura, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endcan
@endforeach
@endsection

@section('scripts')
<script>
    function confirmDelete(event, button) {
        event.preventDefault();
        if (confirm('¿Estás seguro de que deseas eliminar esta factura?')) {
            button.closest('form').submit();
        }
    }

</script>
@endsection