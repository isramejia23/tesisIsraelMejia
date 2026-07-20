@extends('layouts.app')

@section('content')
<div class="container" style="max-width:640px">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
        <h4 class="mb-0"><i class="bi bi-pencil"></i> Editar Servicio</h4>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('catalogo.update', $servicio->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-semibold">Código</label>
                    <input type="text" name="codigo" class="form-control @error('codigo') is-invalid @enderror"
                        value="{{ old('codigo', $servicio->codigo) }}" required>
                    @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre</label>
                    <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                        value="{{ old('nombre', $servicio->nombre) }}" required>
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Categoría</label>
                    <input type="text" name="categoria" class="form-control" list="lista-categorias"
                        value="{{ old('categoria', $servicio->categoria) }}">
                    <datalist id="lista-categorias">
                        @foreach($categorias as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Periodicidad</label>
                        <select name="periodicidad" class="form-select">
                            <option value="">— Sin periodicidad —</option>
                            @foreach(['mensual'=>'Mensual','semestral'=>'Semestral','anual'=>'Anual'] as $val => $label)
                                <option value="{{ $val }}" {{ old('periodicidad', $servicio->periodicidad) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Mes específico</label>
                        <select name="mes" class="form-select">
                            <option value="">— Sin mes —</option>
                            @foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $num => $mes)
                                <option value="{{ $num }}" {{ (int) old('mes', $servicio->mes) === $num ? 'selected' : '' }}>{{ $mes }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Complejidad base <span class="text-muted small">(1 = Simple · 5 = Muy alta)</span></label>
                    <div class="d-flex gap-3 flex-wrap">
                        @foreach([1=>'Simple',2=>'Baja',3=>'Media',4=>'Alta',5=>'Muy alta'] as $val => $lbl)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="complejidad_base"
                                    id="comp-{{ $val }}" value="{{ $val }}"
                                    {{ (int) old('complejidad_base', $servicio->complejidad_base) === $val ? 'checked' : '' }}>
                                <label class="form-check-label" for="comp-{{ $val }}">{{ $val }} – {{ $lbl }}</label>
                            </div>
                        @endforeach
                    </div>
                    @error('complejidad_base')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="genera_obligacion"
                            id="genera-obligacion" value="1"
                            {{ old('genera_obligacion', $servicio->genera_obligacion) ? 'checked' : '' }}>
                        <label class="form-check-label" for="genera-obligacion">Genera obligación</label>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
