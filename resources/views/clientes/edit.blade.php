@extends('layouts.app')

@section('content')
<div class="container-fluid cli-page py-2">

<style>
.cli-page .cli-grad{ background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.cli-page .cli-hero{ border-radius:16px; color:#fff; padding:.95rem 1.3rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; box-shadow:0 8px 24px rgba(20,43,71,.16); background:linear-gradient(135deg,#13317f 0%,#2153b3 55%,#3a74d6 100%); }
.cli-page .cli-hero-ico{ width:46px; height:46px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:1.35rem; background:rgba(255,255,255,.16); box-shadow:inset 0 0 0 1px rgba(255,255,255,.20); flex-shrink:0; }
.cli-page .btn-hero{ background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.30); color:#fff; border-radius:10px; font-weight:600; padding:.45rem .9rem; white-space:nowrap; transition:background .15s ease; }
.cli-page .btn-hero:hover{ background:rgba(255,255,255,.30); color:#fff; }
.cli-page .form-control:focus, .cli-page .form-select:focus{ border-color:#3a74d6; box-shadow:0 0 0 .2rem rgba(33,83,179,.15); }
</style>

    {{-- ===== HERO ===== --}}
    <div class="cli-hero mb-4">
        <div class="d-flex align-items-center">
            <span class="cli-hero-ico me-3"><i class="bi bi-person-lines-fill"></i></span>
            <div>
                <h2 class="mb-1 fw-semibold" style="letter-spacing:.3px;font-size:1.4rem;">Editar Cliente</h2>
                <small style="opacity:.82;"><i class="bi bi-pencil-square me-1"></i> {{ $cliente->nombre_cliente }}</small>
            </div>
        </div>
        <a href="{{ route('clientes.index') }}" class="btn btn-hero">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
    </div>

    <form action="{{ route('clientes.update', $cliente->id_clientes) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
            <!-- Primera columna -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header cli-grad text-white border-0 py-3">
                        <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i> Información Personal</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-floating mb-3">
                            <input type="text" name="nombre_cliente" class="form-control" id="nombre_cliente" 
                                   value="{{ $cliente->nombre_cliente }}" required maxlength="50">
                            <label for="nombre_cliente">Nombre del Cliente</label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input 
                                           value="{{ $cliente->cedula_cliente }}" 
                                           type="text" 
                                            name="cedula_cliente" 
                                            class="form-control" 
                                            id="cedula_cliente" 
                                            required 
                                            minlength="10" 
                                            maxlength="13" 
                                            pattern="[0-9]{10,13}" 
                                            title="La cédula debe tener entre 10 y 13 dígitos numéricos"
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '');" >
                                    <label for="cedula_cliente">Cédula</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input 
                                        type="tel" 
                                        name="telefono_cliente" 
                                        class="form-control" 
                                        id="telefono_cliente" 
                                        value="{{ old('telefono_cliente', $cliente->telefono_cliente ?? '') }}" 
                                        required 
                                        minlength="10" 
                                        maxlength="10" 
                                        pattern="[0-9]{10}" 
                                        title="El teléfono debe tener 10 dígitos numéricos (sin espacios ni guiones)"
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '');" >
                                    <label for="telefono_cliente">Teléfono</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-floating mb-3 mt-3">
                            <input type="email" name="email_cliente" class="form-control" id="email_cliente" 
                                   value="{{ $cliente->email_cliente }}" required maxlength="100">
                            <label for="email_cliente">Correo Electrónico</label>
                        </div>

                    </div>
                </div>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header cli-grad text-white border-0 py-3">
                        <h5 class="mb-0"><i class="bi bi-person-gear me-2"></i> Asesor</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-floating">
                            <select name="id_usuario" class="form-select" id="id_usuario" required
                                @cannot('ver-todos-clientes') disabled @endcannot>
                                @foreach($usuarios as $usuario)
                                    <option value="{{ $usuario->id }}" {{ $cliente->id_usuario == $usuario->id ? 'selected' : '' }}>
                                        {{ $usuario->nombre }} {{ $usuario->apellido }}
                                    </option>
                                @endforeach
                            </select>
                            <label for="id_usuario">Asesor Asignado</label>
                            @cannot('ver-todos-clientes')
                                <input type="hidden" name="id_usuario" value="{{ $cliente->id_usuario }}">
                            @endcannot
                        </div>
                    </div>
                </div>
            </div>

            <!-- Segunda columna -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header cli-grad text-white border-0 py-3">
                        <h5 class="mb-0"><i class="bi bi-building me-2"></i> Información Comercial</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select name="regimen_id" class="form-select" id="regimen_id" required>
                                        @foreach($regimenes as $regimen)
                                            <option value="{{ $regimen->id }}" {{ $cliente->regimen_id == $regimen->id ? 'selected' : '' }}>
                                                {{ $regimen->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <label for="regimen_id">Régimen</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select name="estado" class="form-select" id="estado" required>
                                        <option value="Activo" {{ $cliente->estado == 'Activo' ? 'selected' : '' }}>Activo</option>
                                        <option value="Inactivo" {{ $cliente->estado == 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                                    </select>
                                    <label for="estado">Estado</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-floating mb-3 mt-3">
                            <input type="text" name="actividad" class="form-control" id="actividad" 
                                   value="{{ $cliente->actividad }}" maxlength="200">
                            <label for="actividad">Actividad Económica</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" name="direccion" class="form-control" id="direccion" 
                                   value="{{ $cliente->direccion }}" maxlength="200">
                            <label for="direccion">Dirección</label>
                        </div>

                        <div class="form-floating mb-3 mt-3">
                            <input type="text" name="claves" class="form-control" id="claves" 
                                   value="{{$cliente->claves }}" maxlength="200">
                            <label for="claves">Clave SRI</label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" name="fecha_firma" class="form-control" id="fecha_firma" 
                                           value="{{ $cliente->fecha_firma }}">
                                    <label for="fecha_firma">Fecha de Firma</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" name="fecha_facturacion" class="form-control" id="fecha_facturacion" 
                                           value="{{  $cliente->fecha_facturacion}}">
                                    <label for="fecha_facturacion">Fecha de Plan de Facturación</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select name="complejidad_calculada" class="form-select" id="complejidad_calculada">
                                        <option value="">-- Sin asignar --</option>
                                        @foreach([1 => 'Muy baja', 2 => 'Baja', 3 => 'Media', 4 => 'Alta', 5 => 'Muy alta'] as $val => $label)
                                            <option value="{{ $val }}" {{ $cliente->complejidad_calculada == $val ? 'selected' : '' }}>
                                                {{ $val }} — {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <label for="complejidad_calculada">Complejidad del Cliente</label>
                                </div>
                                @if($cliente->complejidad_calculada_en)
                                    <small class="text-muted ms-1">
                                        Última actualización: {{ \Carbon\Carbon::parse($cliente->complejidad_calculada_en)->format('d/m/Y H:i') }}
                                    </small>
                                @endif
                            </div>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Regresar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Actualizar Cliente
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>


    </form>
</div>

<style>
    .cli-page .card {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 6px 22px rgba(20,43,71,.07);
    }

    .cli-page .form-floating label {
        color: #6c757d;
    }

    .cli-page .form-floating > .form-control:focus ~ label,
    .cli-page .form-floating > .form-control:not(:placeholder-shown) ~ label,
    .cli-page .form-floating > .form-select ~ label {
        color: #2153b3;
    }

    .cli-page .btn-primary {
        background: linear-gradient(135deg,#13317f,#2153b3);
        border: 0;
    }

    .cli-page .btn-primary:hover {
        background: linear-gradient(135deg,#0f2a6c,#1b489c);
    }
</style>
@endsection