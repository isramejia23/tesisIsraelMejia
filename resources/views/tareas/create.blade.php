@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('tareas.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h2 class="mb-0 fw-semibold">Nueva Tarea</h2>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Revisa los siguientes errores:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('tareas.store') }}" method="POST" enctype="multipart/form-data" id="tareaForm">
        @csrf
        <input type="hidden" name="id_clientes" id="id_clientes_hidden" value="{{ old('id_clientes') }}">
        <input type="hidden" name="codigo_servicio" id="codigo_servicio_hidden" value="{{ old('codigo_servicio') }}">

        <div class="row g-4">

            {{-- ===== COLUMNA IZQUIERDA ===== --}}
            <div class="col-xl-7">

                {{-- BÚSQUEDA DE CLIENTE --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-person-circle me-2"></i>Cliente</h6>
                    </div>
                    <div class="card-body">
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text" id="clienteSearch"
                                    class="form-control border-start-0 ps-0"
                                    placeholder="Buscar por nombre o cédula..."
                                    autocomplete="off">
                            </div>
                            <div id="clienteDropdown" class="dropdown-menu w-100 shadow-sm" style="display:none; max-height:260px; overflow-y:auto; position:absolute; z-index:9999;">
                            </div>
                        </div>

                        <div id="clienteSeleccionado" class="mt-3" style="display:none;">
                            <div class="d-flex align-items-center gap-3 p-3 rounded-3 border bg-light">
                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                                    style="width:42px;height:42px;font-size:1.1rem;" id="clienteInicial">?</div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate" id="clienteNombre">—</div>
                                    <div class="text-muted small" id="clienteCedula">—</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" id="btnLimpiarCliente" title="Cambiar cliente">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>

                        @error('id_clientes')
                            <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- CATÁLOGO DE SERVICIOS --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-grid-3x3-gap me-2"></i>Servicio del Catálogo
                            <span class="badge bg-white text-primary ms-2 fw-normal" id="servicioSelBadge" style="display:none;"></span>
                        </h6>
                    </div>
                    <div class="card-body pb-2">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-funnel text-muted"></i>
                            </span>
                            <input type="text" id="catalogoSearch"
                                class="form-control border-start-0 ps-0"
                                placeholder="Filtrar servicios..."
                                autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" id="btnLimpiarServicio" title="Quitar servicio" style="display:none;">
                                <i class="bi bi-x"></i> Quitar
                            </button>
                        </div>

                        <div id="catalogoLista" style="max-height:280px; overflow-y:auto;">
                            @php
                                $porCategoria = $catalogoServicios->groupBy('categoria');
                            @endphp
                            @foreach($porCategoria as $categoria => $servicios)
                                <div class="catalogo-grupo mb-1">
                                    <div class="text-uppercase text-muted px-2 py-1" style="font-size:0.7rem;font-weight:600;letter-spacing:.06em;">
                                        {{ $categoria }}
                                    </div>
                                    @foreach($servicios as $srv)
                                        <div class="catalogo-item d-flex align-items-center gap-2 px-2 py-2 rounded cursor-pointer"
                                            data-id="{{ $srv->id }}"
                                            data-codigo="{{ $srv->codigo }}"
                                            data-nombre="{{ $srv->nombre }}"
                                            data-categoria="{{ $srv->categoria }}"
                                            onclick="seleccionarServicio(this)">
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis fw-mono" style="font-size:.7rem;min-width:52px;text-align:center;">
                                                {{ $srv->codigo }}
                                            </span>
                                            <span class="flex-grow-1 small">{{ $srv->nombre }}</span>
                                            <i class="bi bi-check2 text-primary catalogo-check" style="display:none;"></i>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                            <div id="catalogoVacio" class="text-center text-muted py-4 small" style="display:none;">
                                <i class="bi bi-search me-1"></i> Sin resultados
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DETALLES DE LA TAREA --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-file-text me-2"></i>Detalles</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-muted">Descripción / Nombre de la tarea <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror"
                                value="{{ old('nombre') }}" required placeholder="Ej. Declaración IVA, Nómina enero...">
                            <div class="form-text" id="nombreHint" style="display:none;">
                                <i class="bi bi-link-45deg text-primary"></i> Tomado del catálogo — puedes editarlo
                            </div>
                            @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium small text-muted">N° Factura <span class="text-danger">*</span></label>
                                <input type="text" name="numero_factura" class="form-control @error('numero_factura') is-invalid @enderror"
                                    value="{{ old('numero_factura') }}" required placeholder="001-001-000000001">
                                @error('numero_factura') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium small text-muted">Fecha Facturada <span class="text-danger">*</span></label>
                                <input type="date" name="fecha_facturada" class="form-control @error('fecha_facturada') is-invalid @enderror"
                                    value="{{ old('fecha_facturada', date('Y-m-d')) }}" required>
                                @error('fecha_facturada') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label fw-medium small text-muted">Estado <span class="text-danger">*</span></label>
                                <select name="estado" id="estado" class="form-select @error('estado') is-invalid @enderror" required>
                                    <option value="Pendiente" {{ old('estado','Pendiente') === 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                    <option value="En Proceso" {{ old('estado') === 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                                    <option value="Cumplida"   {{ old('estado') === 'Cumplida'   ? 'selected' : '' }}>Cumplida</option>
                                    <option value="Anulada"    {{ old('estado') === 'Anulada'    ? 'selected' : '' }}>Anulada</option>
                                </select>
                                @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6" id="fechaCumplidaWrap">
                                <label class="form-label fw-medium small text-muted">Fecha Cumplida</label>
                                <input type="date" name="fecha_cumplida" id="fecha_cumplida" class="form-control"
                                    value="{{ old('fecha_cumplida') }}">
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- /col izquierda --}}

            {{-- ===== COLUMNA DERECHA ===== --}}
            <div class="col-xl-5">

                {{-- FINANCIERO --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-cash-coin me-2"></i>Financiero</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label fw-medium small text-muted">Cantidad <span class="text-danger">*</span></label>
                                <input type="number" name="cantidad" id="cantidad" class="form-control @error('cantidad') is-invalid @enderror"
                                    value="{{ old('cantidad', 1) }}" required min="1" step="1">
                                @error('cantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium small text-muted">Precio Unitario <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="precio_unitario" id="precio_unitario" class="form-control @error('precio_unitario') is-invalid @enderror"
                                        value="{{ old('precio_unitario') }}" required min="0" step="0.01" placeholder="0.00">
                                </div>
                                @error('precio_unitario') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mt-3 p-3 rounded-3 bg-light border">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small fw-medium">TOTAL</span>
                                <span class="fw-bold fs-5 text-primary" id="totalDisplay">$ 0.00</span>
                            </div>
                            <input type="hidden" name="total" id="total" value="{{ old('total', '0') }}">
                        </div>
                        @error('total') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- DOCUMENTACIÓN --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-paperclip me-2"></i>Documentación</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-muted">Archivo adjunto</label>
                            <input type="file" name="archivo" class="form-control" id="archivo"
                                accept=".pdf,.doc,.docx,.jpg,.png,.xlsx,.xls,.csv">
                            <div class="form-text">PDF, Word, Excel, JPG, PNG — máx. 5 MB</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium small text-muted">Observaciones</label>
                            <textarea name="observacion" class="form-control" rows="4"
                                placeholder="Notas adicionales...">{{ old('observacion') }}</textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Guardar Tarea
                            </button>
                            <div class="d-flex gap-2">
                                <a href="{{ route('tareas.index') }}" class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-x me-1"></i> Cancelar
                                </a>
                                <button type="reset" class="btn btn-outline-secondary flex-fill" id="btnReset">
                                    <i class="bi bi-eraser me-1"></i> Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- /col derecha --}}
        </div>
    </form>
</div>

<style>
.catalogo-item {
    cursor: pointer;
    transition: background .12s;
    border-radius: .375rem;
}
.catalogo-item:hover {
    background: #f0f5ff;
}
.catalogo-item.selected {
    background: #e8f0fe;
}
.catalogo-item .fw-mono {
    font-family: monospace;
}
#clienteDropdown .dropdown-item {
    white-space: normal;
    cursor: pointer;
}
#clienteDropdown .dropdown-item:hover {
    background: #f0f5ff;
}
.card {
    border-radius: .5rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ─── CATÁLOGO DE SERVICIOS ───────────────────────────────────────────────
    const catalogoSearch   = document.getElementById('catalogoSearch');
    const catalogoLista    = document.getElementById('catalogoLista');
    const catalogoVacio    = document.getElementById('catalogoVacio');
    const codigoHidden     = document.getElementById('codigo_servicio_hidden');
    const nombreInput      = document.getElementById('nombre');
    const nombreHint       = document.getElementById('nombreHint');
    const servicioSelBadge = document.getElementById('servicioSelBadge');
    const btnLimpiarSrv    = document.getElementById('btnLimpiarServicio');

    let selectedItem = null;

    catalogoSearch.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        let found = 0;
        document.querySelectorAll('.catalogo-grupo').forEach(grupo => {
            let grupoVisible = false;
            grupo.querySelectorAll('.catalogo-item').forEach(item => {
                const nombre  = item.dataset.nombre.toLowerCase();
                const codigo  = item.dataset.codigo.toLowerCase();
                const match   = !q || nombre.includes(q) || codigo.includes(q);
                item.style.display = match ? '' : 'none';
                if (match) { grupoVisible = true; found++; }
            });
            grupo.style.display = grupoVisible ? '' : 'none';
        });
        catalogoVacio.style.display = found === 0 ? '' : 'none';
    });

    window.seleccionarServicio = function (el) {
        // Deselect previous
        if (selectedItem) {
            selectedItem.classList.remove('selected');
            selectedItem.querySelector('.catalogo-check').style.display = 'none';
        }

        if (selectedItem === el) {
            // Toggle off
            limpiarServicio();
            return;
        }

        selectedItem = el;
        el.classList.add('selected');
        el.querySelector('.catalogo-check').style.display = '';

        const codigo = el.dataset.codigo;
        const nombre = el.dataset.nombre;

        codigoHidden.value = codigo;
        if (!nombreInput.value || nombreInput.dataset.fromCatalog === '1') {
            nombreInput.value = nombre;
            nombreInput.dataset.fromCatalog = '1';
        }
        nombreHint.style.display = '';
        servicioSelBadge.textContent = codigo + ' · ' + nombre.substring(0, 30) + (nombre.length > 30 ? '…' : '');
        servicioSelBadge.style.display = '';
        btnLimpiarSrv.style.display = '';
    };

    function limpiarServicio() {
        if (selectedItem) {
            selectedItem.classList.remove('selected');
            selectedItem.querySelector('.catalogo-check').style.display = 'none';
            selectedItem = null;
        }
        codigoHidden.value = '';
        if (nombreInput.dataset.fromCatalog === '1') {
            nombreInput.value = '';
            delete nombreInput.dataset.fromCatalog;
        }
        nombreHint.style.display = 'none';
        servicioSelBadge.style.display = 'none';
        btnLimpiarSrv.style.display = 'none';
    }

    nombreInput.addEventListener('input', function () {
        delete this.dataset.fromCatalog;
        nombreHint.style.display = 'none';
    });

    btnLimpiarSrv.addEventListener('click', limpiarServicio);

    // ─── BÚSQUEDA DE CLIENTES (AJAX) ────────────────────────────────────────
    const clienteSearch     = document.getElementById('clienteSearch');
    const clienteDropdown   = document.getElementById('clienteDropdown');
    const idClientesHidden  = document.getElementById('id_clientes_hidden');
    const clienteSelDiv     = document.getElementById('clienteSeleccionado');
    const clienteNombreEl   = document.getElementById('clienteNombre');
    const clienteCedulaEl   = document.getElementById('clienteCedula');
    const clienteInicialEl  = document.getElementById('clienteInicial');
    const btnLimpiarCliente = document.getElementById('btnLimpiarCliente');

    let searchTimeout;

    clienteSearch.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        const q = this.value.trim();

        if (q.length < 2) {
            hideClienteDropdown();
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch(`/api/clientes/buscar?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data => renderClienteDropdown(data, q))
                .catch(() => hideClienteDropdown());
        }, 280);
    });

    function renderClienteDropdown(clientes, q) {
        clienteDropdown.innerHTML = '';

        if (clientes.length === 0) {
            clienteDropdown.innerHTML = '<div class="dropdown-item text-muted small py-2"><i class="bi bi-search me-1"></i>Sin resultados para "' + escHtml(q) + '"</div>';
        } else {
            clientes.forEach(c => {
                const el = document.createElement('div');
                el.className = 'dropdown-item d-flex align-items-center gap-2 py-2';
                el.innerHTML = `
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                        style="width:34px;height:34px;font-size:.85rem;">${escHtml(c.nombre_cliente.charAt(0).toUpperCase())}</div>
                    <div>
                        <div class="fw-medium small">${highlight(escHtml(c.nombre_cliente), q)}</div>
                        <div class="text-muted" style="font-size:.75rem;">${highlight(escHtml(c.cedula_cliente), q)}</div>
                    </div>`;
                el.addEventListener('click', () => seleccionarCliente(c));
                clienteDropdown.appendChild(el);
            });
        }

        clienteDropdown.style.display = 'block';
    }

    function seleccionarCliente(c) {
        idClientesHidden.value = c.id_clientes;
        clienteNombreEl.textContent  = c.nombre_cliente;
        clienteCedulaEl.textContent  = c.cedula_cliente;
        clienteInicialEl.textContent = c.nombre_cliente.charAt(0).toUpperCase();
        clienteSelDiv.style.display  = '';
        clienteSearch.value = '';
        hideClienteDropdown();
    }

    btnLimpiarCliente.addEventListener('click', () => {
        idClientesHidden.value      = '';
        clienteSelDiv.style.display = 'none';
        clienteSearch.value = '';
        clienteSearch.focus();
    });

    document.addEventListener('click', e => {
        if (!clienteSearch.contains(e.target) && !clienteDropdown.contains(e.target)) {
            hideClienteDropdown();
        }
    });

    function hideClienteDropdown() { clienteDropdown.style.display = 'none'; }

    function escHtml(str) {
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function highlight(str, q) {
        if (!q) return str;
        const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
        return str.replace(re, '<mark class="p-0 bg-warning bg-opacity-50">$1</mark>');
    }

    // ─── TOTAL AUTO-CALCULADO ────────────────────────────────────────────────
    const cantidadInput   = document.getElementById('cantidad');
    const precioInput     = document.getElementById('precio_unitario');
    const totalHidden     = document.getElementById('total');
    const totalDisplay    = document.getElementById('totalDisplay');

    function calcularTotal() {
        const cant  = parseFloat(cantidadInput.value)  || 0;
        const precio = parseFloat(precioInput.value)   || 0;
        const tot   = cant * precio;
        totalHidden.value   = tot.toFixed(2);
        totalDisplay.textContent = '$ ' + tot.toLocaleString('es-EC', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    cantidadInput.addEventListener('input', calcularTotal);
    precioInput.addEventListener('input', calcularTotal);
    calcularTotal();

    // ─── FECHA CUMPLIDA CONDICIONAL ──────────────────────────────────────────
    const estadoSel    = document.getElementById('estado');
    const fechaCumpWrap = document.getElementById('fechaCumplidaWrap');

    function toggleFechaCumplida() {
        fechaCumpWrap.style.display = estadoSel.value === 'Cumplida' ? '' : 'none';
    }

    estadoSel.addEventListener('change', toggleFechaCumplida);
    toggleFechaCumplida();

    // ─── RESET LIMPIA ESTADO INTERNO ────────────────────────────────────────
    document.getElementById('btnReset').addEventListener('click', () => {
        setTimeout(() => {
            idClientesHidden.value      = '';
            clienteSelDiv.style.display = 'none';
            limpiarServicio();
            totalHidden.value   = '0';
            totalDisplay.textContent = '$ 0.00';
            toggleFechaCumplida();
        }, 0);
    });

    // ─── VALIDACIÓN PRE-SUBMIT ───────────────────────────────────────────────
    document.getElementById('tareaForm').addEventListener('submit', function (e) {
        if (!idClientesHidden.value) {
            e.preventDefault();
            clienteSearch.classList.add('is-invalid');
            clienteSearch.focus();
            clienteSearch.scrollIntoView({behavior:'smooth', block:'center'});
            return;
        }
        clienteSearch.classList.remove('is-invalid');

        if (estadoSel.value === 'Cumplida' && !document.getElementById('fecha_cumplida').value) {
            e.preventDefault();
            document.getElementById('fecha_cumplida').classList.add('is-invalid');
            document.getElementById('fecha_cumplida').focus();
        }
    });

});
</script>
@endsection
