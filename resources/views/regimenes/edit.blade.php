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
        <span class="reg-hero-ico me-1"><i class="bi bi-pencil"></i></span>
        <div>
            <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.45rem;">Editar Régimen</h2>
            <small style="opacity:.82;"><i class="bi bi-shield-check me-1"></i> {{ $regimen->nombre }}</small>
        </div>
    </div>

    <div class="reg-card" style="max-width:580px;">
        <div class="reg-head"><i class="bi bi-collection"></i><h5>Datos del Régimen</h5></div>
        <div class="card-body">
            <form action="{{ route('regimenes.update', $regimen) }}" method="POST">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                           value="{{ old('nombre', $regimen->nombre) }}" required>
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Periodicidad <span class="text-danger">*</span></label>
                    <select name="periodicidad" class="form-select" required>
                        <option value="mensual"   {{ old('periodicidad', $regimen->periodicidad) == 'mensual'   ? 'selected' : '' }}>Mensual</option>
                        <option value="semestral" {{ old('periodicidad', $regimen->periodicidad) == 'semestral' ? 'selected' : '' }}>Semestral</option>
                        <option value="anual"     {{ old('periodicidad', $regimen->periodicidad) == 'anual'     ? 'selected' : '' }}>Anual</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Día fijo de vencimiento</label>
                    <input type="number" name="dia_fijo" class="form-control"
                           value="{{ old('dia_fijo', $regimen->dia_fijo) }}" min="1" max="31">
                    <div class="form-text">Vacío = según 9no dígito de la cédula.</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Mes de vencimiento</label>
                    <select name="mes_vencimiento" class="form-select">
                        <option value="">-- No aplica --</option>
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ old('mes_vencimiento', $regimen->mes_vencimiento) == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                        @endfor
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Actualizar</button>
                    <a href="{{ route('regimenes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
