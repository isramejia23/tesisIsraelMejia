@extends('layouts.app')

@section('content')
<div class="container-fluid niv-page py-2">

<style>
.niv-page{ --niv-line:#e6ebf2; }
.niv-page .niv-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.niv-page .niv-head{ color:#fff; padding:.6rem 1.1rem; display:flex; justify-content:space-between; align-items:center; gap:.75rem; flex-wrap:wrap; }
.niv-page .niv-head h5{ margin:0; font-weight:600; letter-spacing:.2px; font-size:1.02rem; }
.niv-page .niv-head .niv-sub{ opacity:.78; font-size:.72rem; display:block; }
.niv-page .niv-ico{ width:36px; height:36px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-size:1rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.18); flex-shrink:0; }
.niv-page .niv-metric{ text-align:right; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.20); border-radius:9px; padding:.3rem .7rem; min-width:104px; }
.niv-page .niv-metric .lbl{ font-size:.58rem; text-transform:uppercase; letter-spacing:.7px; opacity:.82; }
.niv-page .niv-metric .val{ font-weight:700; line-height:1; margin-top:.2rem; font-size:1.18rem; }
.niv-page .niv-metric .val small{ font-size:.78rem; font-weight:500; opacity:.85; margin-left:.2rem; }
.niv-page .g-blue { background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.niv-page .g-green{ background:linear-gradient(135deg,#1b5e43 0%,#2f8f63 100%); }
.niv-page .g-slate{ background:linear-gradient(135deg,#102a73 0%,#27509f 100%); }
.niv-page .g-cyan { background:linear-gradient(135deg,#13569d 0%,#2a7fcc 100%); }
.niv-page .asesor-card{ border:1px solid var(--niv-line); border-left:4px solid var(--niv-line); border-radius:12px; height:100%; background:#fff; transition:transform .15s ease, box-shadow .15s ease; }
.niv-page .asesor-card:hover{ transform:translateY(-3px); box-shadow:0 8px 20px rgba(20,43,71,.10); }
.niv-page .asesor-card.is-over{ border-left-color:#e03131; }
.niv-page .asesor-card.is-ok{ border-left-color:#2f9e44; }
.niv-page .niv-progress{ height:6px; border-radius:4px; background:#eceff3; overflow:hidden; }
.niv-page .niv-progress .progress-bar{ border-radius:4px; transition:width .6s ease; }
.niv-page .niv-table{ margin:0; }
.niv-page .niv-table thead th{ font-size:.72rem; text-transform:uppercase; letter-spacing:.4px; border:0; }
.niv-page .niv-table tbody td{ vertical-align:middle; }
.niv-page .niv-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); }
.niv-page .niv-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.niv-page .niv-status{ border-radius:50rem; padding:.4rem .9rem; font-size:.85rem; font-weight:600; background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.26); white-space:nowrap; }
.niv-page .btn-niv{ background:linear-gradient(135deg,#1f3a5f,#2b5b8c); color:#fff; border:0; border-radius:10px; font-weight:600; }
.niv-page .btn-niv:hover{ background:linear-gradient(135deg,#1a3050,#24507c); color:#fff; }
</style>

    {{-- ===== HERO ===== --}}
    @php
        $estadoDot = match($nivelacion->estado) {
            'pendiente' => '#ffd43b',
            'aplicada'  => '#51cf66',
            'parcial'   => '#74c0fc',
            'rechazada' => '#ced4da',
            default     => '#ced4da',
        };
    @endphp
    <div class="niv-hero g-blue mb-4">
        <div class="d-flex align-items-center">
            <span class="niv-hero-ico me-3"><i class="bi bi-robot"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Nivelación de Carga Laboral</h2>
                <small style="opacity:.82;">
                    <i class="bi bi-clock-history me-1"></i>
                    Generado el {{ $nivelacion->created_at->format('d/m/Y H:i') }}
                    por {{ $nivelacion->generadoPor->nombre ?? 'Sistema' }}
                </small>
            </div>
        </div>
        <span class="niv-status">
            <i class="bi bi-circle-fill me-1" style="font-size:.5rem;vertical-align:middle;color:{{ $estadoDot }};"></i>
            {{ ucfirst($nivelacion->estado) }}
        </span>
    </div>

    @if(session('import_ok'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> {{ session('import_ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show">
            <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">

        {{-- ============================================================
             SECCIÓN 1: ANÁLISIS DE CARGA POR ASESOR
        ============================================================ --}}
        @php
            $metricasDespues = $nivelacion->metricas_despues ?? [];
            $hayDespues = !empty($metricasDespues);
            $maxPuntosAntes = max(array_column($nivelacion->metricas_antes, 'carga_puntos') ?: [1]);
            $umbralAntes = collect($nivelacion->metricas_antes)->avg('carga_puntos');
        @endphp

        {{-- ANTES --}}
        <div class="col-12">
            <div class="niv-card">
                <div class="niv-head g-blue">
                    <div class="d-flex align-items-center">
                        <span class="niv-ico me-3"><i class="bi bi-bar-chart-fill"></i></span>
                        <div>
                            <h5>{{ $hayDespues ? 'Carga Antes de la Redistribución' : 'Análisis de Carga' }}</h5>
                            <span class="niv-sub">Distribución de puntos por asesor</span>
                        </div>
                    </div>
                    <div class="niv-metric">
                        <div class="lbl">Promedio del equipo</div>
                        <div class="val">{{ number_format($umbralAntes, 1) }}<small>pts</small></div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($nivelacion->metricas_antes as $m)
                            @php
                                $pct   = $maxPuntosAntes > 0 ? min(100, round($m['carga_puntos'] / $maxPuntosAntes * 100)) : 0;
                                $sobre = $m['sobrecargado'];
                                $barColor = $sobre ? '#e03131' : '#2f9e44';
                            @endphp
                            <div class="col-md-3 col-lg-2">
                                <div class="asesor-card {{ $sobre ? 'is-over' : 'is-ok' }}">
                                    <div class="p-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div class="text-truncate">
                                                <span class="fw-semibold" style="font-size:0.78rem;">{{ $m['nombre'] }}</span>
                                                <span class="text-muted ms-1" style="font-size:0.7rem;">#{{ $m['asesor_id'] }}</span>
                                            </div>
                                            <span class="badge rounded-pill" style="font-size:.6rem;background:{{ $sobre ? '#ffe3e3' : '#e6f4ea' }};color:{{ $sobre ? '#c92a2a' : '#2b8a3e' }};">
                                                {{ $sobre ? 'Sobrecargado' : 'Balanceado' }}
                                            </span>
                                        </div>
                                        <div class="progress niv-progress mb-1">
                                            <div class="progress-bar" style="width:{{ $pct }}%;background:{{ $barColor }};"></div>
                                        </div>
                                        <div class="d-flex justify-content-between" style="font-size:0.72rem;">
                                            <span class="fw-bold" style="color:{{ $barColor }}">{{ $m['carga_puntos'] }} pts</span>
                                            <span class="text-muted">{{ $m['tareas_pendientes'] }} tareas</span>
                                            @if($m['tareas_urgentes'] > 0)
                                                <span class="text-danger fw-bold"><i class="bi bi-clock-fill"></i> {{ $m['tareas_urgentes'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- DESPUÉS (solo si ya se aplicó) --}}
        @if($hayDespues)
        @php
            $maxPuntosDespues = max(array_column($metricasDespues, 'carga_puntos') ?: [1]);
            $umbralDespues = collect($metricasDespues)->avg('carga_puntos');
            $mapaAntes = collect($nivelacion->metricas_antes)->keyBy('asesor_id');
        @endphp
        <div class="col-12">
            <div class="niv-card">
                <div class="niv-head g-green">
                    <div class="d-flex align-items-center">
                        <span class="niv-ico me-3"><i class="bi bi-bar-chart-steps"></i></span>
                        <div>
                            <h5>Carga Después de la Redistribución</h5>
                            <span class="niv-sub">Resultado tras aplicar las reasignaciones</span>
                        </div>
                    </div>
                    <div class="niv-metric">
                        <div class="lbl">Promedio del equipo</div>
                        <div class="val">{{ number_format($umbralDespues, 1) }}<small>pts</small></div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($metricasDespues as $m)
                            @php
                                $pct   = $maxPuntosDespues > 0 ? min(100, round($m['carga_puntos'] / $maxPuntosDespues * 100)) : 0;
                                $sobre = $m['sobrecargado'];
                                $barColor = $sobre ? '#e03131' : '#2f9e44';
                                $antes = $mapaAntes[$m['asesor_id']] ?? null;
                                $diff = $antes ? ($m['carga_puntos'] - $antes['carga_puntos']) : 0;
                            @endphp
                            <div class="col-md-3 col-lg-2">
                                <div class="asesor-card {{ $sobre ? 'is-over' : 'is-ok' }}">
                                    <div class="p-2">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <div class="text-truncate">
                                                <strong style="font-size:0.78rem;">{{ $m['nombre'] }}</strong>
                                                <span class="text-muted ms-1" style="font-size:0.7rem;">#{{ $m['asesor_id'] }}</span>
                                            </div>
                                            <span class="badge rounded-pill" style="font-size:.6rem;background:{{ $sobre ? '#ffe3e3' : '#e6f4ea' }};color:{{ $sobre ? '#c92a2a' : '#2b8a3e' }};">
                                                {{ $sobre ? 'Sobrecargado' : 'Balanceado' }}
                                            </span>
                                        </div>
                                        <div class="progress niv-progress mb-1">
                                            <div class="progress-bar" style="width:{{ $pct }}%;background:{{ $barColor }};"></div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-1" style="font-size:0.72rem;">
                                            <span class="fw-bold" style="color:{{ $barColor }}">{{ $m['carga_puntos'] }} pts</span>
                                            <span class="text-muted">{{ $m['tareas_pendientes'] }} tar.</span>
                                            @if($diff != 0)
                                                <span class="{{ $diff < 0 ? 'text-success' : 'text-danger' }} fw-bold">
                                                    {{ $diff > 0 ? '+' : '' }}{{ $diff }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ============================================================
             SECCIÓN 2: RESUMEN DE LA IA
        ============================================================ --}}
        <div class="col-12">
            <div class="niv-card">
                <div class="niv-head g-slate">
                    <div class="d-flex align-items-center">
                        <span class="niv-ico me-3"><i class="bi bi-chat-quote-fill"></i></span>
                        <div>
                            <h5>Diagnóstico de la IA</h5>
                            <span class="niv-sub">Análisis generado automáticamente</span>
                        </div>
                    </div>
                </div>
                <div class="card-body d-flex align-items-start" style="background:#f7f9fc;">
                    <i class="bi bi-quote" style="font-size:2.2rem;line-height:1;color:#c2cfe0;"></i>
                    <p class="mb-0 fst-italic ms-2" style="color:#33415c;">{{ $nivelacion->resumen_ia ?? 'Sin análisis disponible.' }}</p>
                </div>
            </div>
        </div>

        {{-- ============================================================
             SECCIÓN 2b: VISTA PREVIA DINÁMICA (solo en estado pendiente)
        ============================================================ --}}
        @php $sugerencias = collect($nivelacion->sugerencias ?? []); @endphp

        @if($sugerencias->count() > 0 && $nivelacion->estado === 'pendiente')
        <div class="col-12">
            <div class="niv-card">
                <div class="niv-head g-cyan">
                    <div class="d-flex align-items-center">
                        <span class="niv-ico me-3"><i class="bi bi-eye-fill"></i></span>
                        <div>
                            <h5>Vista Previa tras Aplicar Seleccionadas</h5>
                            <span class="niv-sub">Simulación en tiempo real de la redistribución</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-2" style="background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.26);" id="preview-promedio-badge">Promedio: — pts</span>
                        <span class="badge rounded-pill px-3 py-2" style="background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.20);" id="preview-sel-badge">0 seleccionadas</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2" id="preview-cards"></div>
                </div>
            </div>
        </div>
        @endif

        {{-- ============================================================
             SECCIÓN 3: SUGERENCIAS DE REDISTRIBUCIÓN (lo principal)
        ============================================================ --}}

        @if($sugerencias->count() > 0 && $nivelacion->estado === 'pendiente')
        <div class="col-12">
            <form action="{{ route('nivelacion.aplicar', $nivelacion->id) }}" method="POST">
                @csrf
                <div class="niv-card">
                    <div class="niv-head g-blue">
                        <div class="d-flex align-items-center">
                            <span class="niv-ico me-3"><i class="bi bi-arrow-left-right"></i></span>
                            <div>
                                <h5>Redistribución Sugerida</h5>
                                <span class="niv-sub">{{ $sugerencias->count() }} tarea(s) propuestas para reasignar</span>
                            </div>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="selAll" onchange="toggleAll(this)">
                            <label class="form-check-label text-white fw-bold" for="selAll">Todas</label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover niv-table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width:50px"></th>
                                    <th>Tarea</th>
                                    <th>Cliente</th>
                                    <th>Asesor actual</th>
                                    <th>Reasignar a</th>
                                    <th class="text-center">Peso</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sugerencias as $s)
                                <tr>
                                    <td class="text-center">
                                        <input class="form-check-input sugerencia-check" type="checkbox"
                                               name="sugerencias[]" value="{{ $s['tarea_id'] }}" checked>
                                    </td>
                                    <td class="small fw-semibold">{{ $s['tarea_nombre'] ?? 'N/A' }}</td>
                                    <td class="small text-muted">{{ $s['cliente_nombre'] ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1" style="background:#ffe3e3;color:#c92a2a;">
                                            <i class="bi bi-person-fill me-1"></i>{{ $s['asesor_origen'] ?? $s['asesor_origen_id'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1" style="background:#e6f4ea;color:#2b8a3e;">
                                            <i class="bi bi-person-check-fill me-1"></i>{{ $s['asesor_destino'] ?? $s['asesor_destino_id'] }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill px-2 py-1" style="background:#1f3a5f;color:#fff;">{{ $s['puntos'] ?? '—' }} pts</span>
                                    </td>
                                    <td class="small text-muted fst-italic">{{ $s['justificacion'] ?? '' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center" style="background:#f7f9fc;border-top:1px solid var(--niv-line);">
                        <a href="{{ route('nivelacion.rechazar', $nivelacion->id) }}"
                           class="btn btn-outline-secondary"
                           onclick="return confirm('¿Rechazar todas las sugerencias? Las tareas quedan sin cambios.')">
                            <i class="bi bi-x-circle me-1"></i> Rechazar todo
                        </a>
                        <button type="submit" class="btn btn-niv px-4 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Aplicar seleccionadas
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @elseif($sugerencias->count() > 0)
        {{-- Ya procesada: solo mostrar resultado --}}
        <div class="col-12">
            <div class="niv-card">
                <div class="niv-head g-slate">
                    <div class="d-flex align-items-center">
                        <span class="niv-ico me-3"><i class="bi bi-clipboard-check"></i></span>
                        <div>
                            <h5>Redistribución Aplicada</h5>
                            <span class="niv-sub">Resumen de las reasignaciones procesadas</span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover niv-table align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Tarea</th>
                                <th>De</th>
                                <th>Para</th>
                                <th class="text-center">Peso</th>
                                <th class="text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sugerencias as $s)
                            <tr>
                                <td>{{ $s['tarea_nombre'] ?? 'N/A' }}</td>
                                <td><span class="badge rounded-pill" style="background:#eef1f6;color:#5a6b85;">{{ $s['asesor_origen'] ?? $s['asesor_origen_id'] }}</span></td>
                                <td><span class="badge rounded-pill" style="background:#1f3a5f;color:#fff;">{{ $s['asesor_destino'] ?? $s['asesor_destino_id'] }}</span></td>
                                <td class="text-center"><span class="badge rounded-pill border" style="background:#f7f9fc;color:#33415c;">{{ $s['puntos'] ?? '—' }} pts</span></td>
                                <td class="text-center">
                                    @if(isset($s['aplicada']) && $s['aplicada'])
                                        <span class="badge bg-success"><i class="bi bi-check-lg"></i> Aplicada</span>
                                    @else
                                        <span class="badge bg-secondary">Omitida</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @else
        <div class="col-12">
            <div class="niv-card">
                <div class="card-body d-flex align-items-center gap-3" style="border-left:5px solid #2f9e44;">
                    <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                          style="width:48px;height:48px;border-radius:14px;background:#e6f4ea;color:#2b8a3e;font-size:1.5rem;">
                        <i class="bi bi-check-circle-fill"></i>
                    </span>
                    <div>
                        <h6 class="mb-1 fw-semibold" style="color:#1e3a2f;">Equipo balanceado</h6>
                        <span class="text-muted">Todos los asesores están dentro del rango de carga esperado. No se requieren reasignaciones.</span>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ============================================================
             SECCIÓN 4: CLIENTES SIN REGISTRAR (al final, colapsable)
        ============================================================ --}}
        @if($enEspera->count() > 0)
        <div class="col-12">
            <div class="niv-card">
                <div class="card-header bg-white border-bottom py-3"
                     style="cursor:pointer" data-bs-toggle="collapse" data-bs-target="#collapseEspera">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 d-flex align-items-center" style="color:#33415c;">
                            <span class="d-inline-flex align-items-center justify-content-center me-2"
                                  style="width:34px;height:34px;border-radius:9px;background:#fff4e6;color:#e8590c;">
                                <i class="bi bi-person-x"></i>
                            </span>
                            Clientes Pendientes de Registro
                            <span class="badge rounded-pill ms-2" style="background:#fff4e6;color:#e8590c;">{{ $enEspera->count() }}</span>
                        </h6>
                        <i class="bi bi-chevron-down text-muted"></i>
                    </div>
                </div>
                <div class="collapse" id="collapseEspera">
                    <div class="card-body p-0">
                        <table class="table table-hover niv-table mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Cédula</th>
                                    <th>Nombre en Factura</th>
                                    <th class="text-center">Tareas en Espera</th>
                                    <th class="text-center">Desde</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($enEspera as $pendiente)
                                <tr>
                                    <td><code>{{ $pendiente->cedula }}</code></td>
                                    <td>{{ $pendiente->nombre_cliente }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ $pendiente->total_tareas }}</span>
                                    </td>
                                    <td class="text-center">{{ \Carbon\Carbon::parse($pendiente->fecha_min)->format('d/m/Y') }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('clientes.create') }}"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-person-plus"></i> Registrar
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-muted small bg-light">
                        <i class="bi bi-info-circle me-1"></i>
                        Al registrar el cliente con la misma cédula, sus tareas se procesarán automáticamente.
                    </div>
                </div>
            </div>
        </div>
        @endif

    </div>{{-- /row --}}

    <div class="mt-4 mb-2">
        <a href="{{ route('importar.excel.form') }}" class="btn btn-outline-secondary rounded-3 px-3">
            <i class="bi bi-arrow-left me-1"></i> Volver al Import
        </a>
    </div>

</div>
@endsection

@section('scripts')
<script>
const metricasAntes    = @json($nivelacion->metricas_antes);
const todasSugerencias = @json($nivelacion->sugerencias ?? []);

function calcularUmbral(metricas) {
    const n = metricas.length;
    if (n < 2) return (metricas[0]?.carga_puntos ?? 0) * 1.3;
    const prom = metricas.reduce((a, m) => a + m.carga_puntos, 0) / n;
    const varianza = metricas.reduce((a, m) => a + Math.pow(m.carga_puntos - prom, 2), 0) / n;
    return prom + Math.sqrt(varianza);
}

const umbralOriginal = calcularUmbral(metricasAntes);

function actualizarPreview() {
    const container = document.getElementById('preview-cards');
    if (!container) return;

    const checks   = document.querySelectorAll('.sugerencia-check');
    const checkeadas = Array.from(checks).filter(c => c.checked).map(c => parseInt(c.value));

    // Simular cargas y conteo de tareas
    const cargaSim  = {};
    const tareasSim = {};
    metricasAntes.forEach(m => {
        cargaSim[m.asesor_id]  = m.carga_puntos;
        tareasSim[m.asesor_id] = m.tareas_pendientes;
    });

    todasSugerencias.forEach(s => {
        if (!checkeadas.includes(s.tarea_id)) return;
        cargaSim[s.asesor_origen_id]  = (cargaSim[s.asesor_origen_id]  || 0) - s.puntos;
        cargaSim[s.asesor_destino_id] = (cargaSim[s.asesor_destino_id] || 0) + s.puntos;
        tareasSim[s.asesor_origen_id]  = (tareasSim[s.asesor_origen_id]  || 0) - 1;
        tareasSim[s.asesor_destino_id] = (tareasSim[s.asesor_destino_id] || 0) + 1;
    });

    const cargas  = Object.values(cargaSim);
    const maxPts  = Math.max(...cargas, 1);
    const promedio = cargas.reduce((a, b) => a + b, 0) / cargas.length;

    // Actualizar badges del header
    document.getElementById('preview-promedio-badge').textContent =
        'Promedio: ' + promedio.toFixed(1) + ' pts';
    document.getElementById('preview-sel-badge').textContent =
        checkeadas.length + ' seleccionada' + (checkeadas.length !== 1 ? 's' : '');

    // Renderizar cards
    container.innerHTML = metricasAntes.map(m => {
        const carga  = cargaSim[m.asesor_id]  ?? m.carga_puntos;
        const tareas = tareasSim[m.asesor_id] ?? m.tareas_pendientes;
        const diff   = Math.round(carga - m.carga_puntos);
        const pct    = Math.min(100, Math.round(carga / maxPts * 100));
        const sobre  = carga > umbralOriginal;
        const barColor   = sobre ? '#e03131' : '#2f9e44';
        const stateClass = sobre ? 'is-over' : 'is-ok';
        const pillBg  = sobre ? '#ffe3e3' : '#e6f4ea';
        const pillTxt = sobre ? '#c92a2a' : '#2b8a3e';
        const diffHtml = diff !== 0
            ? `<span class="${diff < 0 ? 'text-success' : 'text-danger'} fw-bold">${diff > 0 ? '+' : ''}${diff}</span>`
            : '<span class="text-muted">—</span>';

        return `
        <div class="col-md-3 col-lg-2">
            <div class="asesor-card ${stateClass}">
                <div class="p-2">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="text-truncate">
                            <strong style="font-size:0.78rem;">${m.nombre}</strong>
                            <span class="text-muted ms-1" style="font-size:0.7rem;">#${m.asesor_id}</span>
                        </div>
                        <span class="badge rounded-pill" style="font-size:.6rem;background:${pillBg};color:${pillTxt};">
                            ${sobre ? 'Sobrecargado' : 'Balanceado'}
                        </span>
                    </div>
                    <div class="progress niv-progress mb-1">
                        <div class="progress-bar" style="width:${pct}%;background:${barColor};"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1" style="font-size:0.72rem;">
                        <span class="fw-bold" style="color:${barColor}">${Math.round(carga)} pts</span>
                        <span class="text-muted">${tareas} tar.</span>
                        ${diffHtml}
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function toggleAll(master) {
    document.querySelectorAll('.sugerencia-check').forEach(cb => cb.checked = master.checked);
    actualizarPreview();
}

document.addEventListener('DOMContentLoaded', () => {
    // Escuchar cada checkbox individualmente
    document.querySelectorAll('.sugerencia-check').forEach(cb => {
        cb.addEventListener('change', actualizarPreview);
    });
    // Render inicial con todas marcadas
    actualizarPreview();
});
</script>
@endsection
