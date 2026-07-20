@extends('layouts.app')

@section('content')
<div class="container reg-page py-2">

<style>
.reg-page .reg-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.reg-page .reg-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.reg-page .reg-card{ border:0; border-radius:16px; overflow:hidden; box-shadow:0 6px 22px rgba(20,43,71,.07); }
.reg-page .reg-head{ color:#fff; padding:.6rem 1.1rem; display:flex; align-items:center; gap:.6rem; background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.reg-page .reg-head h5{ margin:0; font-weight:600; font-size:1rem; }
.reg-page .form-control:focus, .reg-page .form-select:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
.reg-page .btn-primary{ background:linear-gradient(135deg,#13317f,#2153b3); border:0; }
.reg-page .btn-primary:hover{ background:linear-gradient(135deg,#0f2a6c,#1b489c); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="reg-hero mb-4">
        <span class="reg-hero-ico me-1"><i class="bi bi-plus-circle"></i></span>
        <div>
            <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Crear Régimen</h2>
            <small style="opacity:.82;"><i class="bi bi-shield-check me-1"></i> Define un nuevo régimen tributario</small>
        </div>
    </div>

    <div class="reg-card" style="max-width:580px;">
        <div class="reg-head"><i class="bi bi-collection"></i><h5>Datos del Régimen</h5></div>
        <div class="card-body">
            <form action="{{ route('regimenes.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                           value="{{ old('nombre') }}" placeholder="Ej: RIMPE, Régimen General..." required>
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Periodicidad <span class="text-danger">*</span></label>
                    <select name="periodicidad" class="form-select @error('periodicidad') is-invalid @enderror" required>
                        <option value="mensual"   {{ old('periodicidad') == 'mensual'   ? 'selected' : '' }}>Mensual</option>
                        <option value="semestral" {{ old('periodicidad') == 'semestral' ? 'selected' : '' }}>Semestral</option>
                        <option value="anual"     {{ old('periodicidad') == 'anual'     ? 'selected' : '' }}>Anual</option>
                    </select>
                    @error('periodicidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Día fijo de vencimiento</label>
                    <input type="number" name="dia_fijo" class="form-control @error('dia_fijo') is-invalid @enderror"
                           value="{{ old('dia_fijo') }}" min="1" max="31" placeholder="Ej: 28 (vacío = según 9no dígito cédula)">
                    <div class="form-text">Si se deja vacío, el vencimiento se calculará usando el 9no dígito de la cédula del cliente.</div>
                    @error('dia_fijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Mes de vencimiento (para regímenes anuales/semestrales)</label>
                    <select name="mes_vencimiento" class="form-select @error('mes_vencimiento') is-invalid @enderror">
                        <option value="">-- No aplica / Todos los meses --</option>
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ old('mes_vencimiento') == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                        @endfor
                    </select>
                    @error('mes_vencimiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Guardar</button>
                    <a href="{{ route('regimenes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
