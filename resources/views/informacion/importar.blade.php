@extends('layouts.app')

@section('content')
<div class="container imp-page py-2">

<style>
.imp-page{ --imp-line:#e6ebf2; max-width:880px; }
.imp-page .imp-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; align-items:center; gap:1rem; flex-wrap:wrap;
    background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); box-shadow:0 8px 24px rgba(20,43,71,.16); }
.imp-page .imp-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center;
    font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.imp-page .imp-card{ border:0; border-radius:16px; overflow:hidden; background:#fff; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.imp-page .imp-head{ color:#fff; padding:.6rem 1.1rem; display:flex; align-items:center; gap:.75rem;
    background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.imp-page .imp-head h5{ margin:0; font-weight:600; letter-spacing:.2px; font-size:1.02rem; }
.imp-page .imp-head .imp-sub{ opacity:.78; font-size:.72rem; display:block; }
.imp-page .imp-ico{ width:36px; height:36px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center;
    font-size:1rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.18); flex-shrink:0; }

/* Zona de carga */
.imp-page .imp-drop{ position:relative; border:2px dashed #c3d0e6; border-radius:14px; background:#f7f9fc;
    padding:2rem 1.25rem; text-align:center; transition:border-color .15s ease, background .15s ease; }
.imp-page .imp-drop:hover{ border-color:#3a74d6; background:#eef3fc; }
.imp-page .imp-drop.is-drag{ border-color:#2153b3; background:#e7eefb; }
.imp-page .imp-drop.has-file{ border-style:solid; border-color:#2f8f63; background:#f0faf4; }
.imp-page .imp-drop input[type=file]{ position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; }
.imp-page .imp-drop .imp-cloud{ width:58px; height:58px; border-radius:16px; display:inline-flex; align-items:center; justify-content:center;
    font-size:1.7rem; color:#2153b3; background:#e7eefb; margin-bottom:.6rem; transition:all .15s ease; }
.imp-page .imp-drop.has-file .imp-cloud{ color:#2f8f63; background:#dcf3e6; }
.imp-page .imp-filename{ margin-top:.65rem; font-weight:600; color:#2b8a3e; font-size:.9rem; }
.imp-page .imp-filename:empty{ display:none; }
.imp-page .btn-imp{ background:linear-gradient(135deg,#13317f,#2153b3); color:#fff; border:0; border-radius:10px; font-weight:600; padding:.6rem 1rem; }
.imp-page .btn-imp:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); color:#fff; }
</style>

    {{-- ===== HERO ===== --}}
    <div class="imp-hero mb-4">
        <span class="imp-hero-ico"><i class="bi bi-file-earmark-spreadsheet"></i></span>
        <div>
            <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Importar Archivos Excel</h2>
            <small style="opacity:.82;">
                <i class="bi bi-info-circle me-1"></i>
                Carga masiva de tareas y facturas desde una hoja de cálculo
            </small>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {!! nl2br(e(session('success'))) !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ===== TARJETA: IMPORTAR TAREAS ===== --}}
    <div class="imp-card">
        <div class="imp-head">
            <span class="imp-ico"><i class="bi bi-list-task"></i></span>
            <div>
                <h5>Importar Tareas</h5>
                <span class="imp-sub">Crea facturas y tareas para clientes existentes</span>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-2 mb-3 p-2 rounded-3" style="background:#eef3fc;">
                <i class="bi bi-info-circle-fill" style="color:#2153b3;"></i>
                <small class="text-muted mb-0">
                    Sube el archivo Excel de tareas. Se generan automáticamente las facturas y tareas
                    para los clientes ya registrados; las cédulas sin cliente quedan en espera.
                </small>
            </div>

            <form action="{{ route('importar.excel') }}" method="POST" enctype="multipart/form-data" id="impForm">
                @csrf
                <label class="form-label fw-semibold mb-2" style="color:#33415c;">Archivo Excel de tareas</label>

                <div class="imp-drop" id="impDrop">
                    <input type="file" name="archivo" id="archivo" accept=".xlsx,.xls" required>
                    <div class="imp-cloud" id="impCloud"><i class="bi bi-cloud-arrow-up"></i></div>
                    <div class="fw-semibold" style="color:#33415c;">
                        Haz clic para seleccionar <span class="text-muted fw-normal">o arrastra tu Excel aquí</span>
                    </div>
                    <small class="text-muted">Formatos admitidos: <code>.xlsx</code> · <code>.xls</code></small>
                    <div class="imp-filename" id="impFileName"></div>
                </div>

                <button type="submit" class="btn btn-imp w-100 mt-3">
                    <i class="bi bi-upload me-1"></i> Importar Tareas
                </button>
            </form>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
(function () {
    var drop  = document.getElementById('impDrop');
    var input = document.getElementById('archivo');
    var name  = document.getElementById('impFileName');
    var cloud = document.getElementById('impCloud');
    if (!drop || !input) return;

    function showFile() {
        if (input.files && input.files.length) {
            name.textContent = '✓ ' + input.files[0].name;
            drop.classList.add('has-file');
            cloud.innerHTML = '<i class="bi bi-file-earmark-check"></i>';
        } else {
            name.textContent = '';
            drop.classList.remove('has-file');
            cloud.innerHTML = '<i class="bi bi-cloud-arrow-up"></i>';
        }
    }

    input.addEventListener('change', showFile);

    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-drag'); });
    });
})();
</script>
@endsection
