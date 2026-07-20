<?php

use Illuminate\Support\Facades\Route;
//contoladors
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Auth\ClienteLoginController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\TareaCargadaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ObligacionesController;
//nuevas rutas
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ReporteController;
// Nuevos controladores de administración
use App\Http\Controllers\RegimenController;
use App\Http\Controllers\NivelacionController;
use App\Http\Controllers\CatalogoServicioController;
use App\Http\Controllers\TipoObligacionController;



Route::get('/', function () {
    return view('welcome');
});


Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::get('cliente/login', [ClienteLoginController::class, 'showLoginForm'])->name('cliente.login');
Route::post('cliente/login', [ClienteLoginController::class, 'login'])->name('cliente.login.post');
Route::post('cliente/logout', [ClienteLoginController::class, 'logout'])->name('cliente.logout');


// Ruta del dashboard de clientes (protegida por el guardia 'cliente')
Route::middleware('auth:cliente')->group(function () {
    Route::get('clientes/dashboard', function () {
        return view('clientes.dashboard');
    })->name('clientes.dashboard');
});



Route::middleware('auth:cliente')->group(function () {
    Route::get('/clientes/tareas', [TareaController::class, 'clientestareas'])->name('clientes.tareas');
});



Route::middleware(['auth'])->group(function () {
    Route::get('/tareas/filtros-avanzados', [TareaController::class, 'indexFiltrosAvanzados'])->name('tareas.filtros_avanzados'); 
    Route::get('/tareas/reporte', [ReporteController::class, 'generarReporte'])->name('tareas.reporte');
    Route::get('/tareas/reporte-agrupado', [ReporteController::class, 'generarReporteAgrupado'])->name('tareas.reporte_agrupado'); 
});



Route::group(['middleware'=> ['auth']],function(){

    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::get('/home/obligaciones', [HomeController::class, 'obligacionesPorMes'])->name('home.obligaciones');

    
    Route::resource('usuarios', UsuarioController::class);
    Route::resource('roles', RolController::class);
    Route::resource('clientes', ClienteController::class);

    

    Route::resource('tareas', TareaController::class);
    Route::put('tarea/{tarea}/estado', [TareaController::class, 'updateEstado'])->name('tareas.updateEstado');
    Route::get('/tareas/buscar', [TareaController::class, 'buscarPorCedula'])->name('tareas.buscar');

    
    // Mostrar formulario para transferir la tarea
    Route::get('/tareas/{id}/transferir', [TareaController::class, 'formTransferir'])->name('tareas.formTransferir');
    // Procesar el formulario de transferencia
    Route::post('/tareas/{id}/transferir', [TareaController::class, 'transferir'])->name('tareas.transferir');
    //excel
    Route::get('/reporte-tareas/excel', [ReporteController::class, 'exportarExcelAgrupado'])->name('reporte.tareas.excel');

    
    // Nivelación IA
    Route::get('/nivelacion/{id}', [NivelacionController::class, 'show'])->name('nivelacion.show');
    Route::post('/nivelacion/{id}/aplicar', [NivelacionController::class, 'aplicar'])->name('nivelacion.aplicar');
    Route::get('/nivelacion/{id}/rechazar', [NivelacionController::class, 'rechazar'])->name('nivelacion.rechazar');

    Route::get('/importar-excel', function () {
        return view('informacion.importar');
    })->name('importar.excel.form');
    Route::post('/importar-excel', [TareaCargadaController::class, 'importarExcel'])->name('importar.excel');
    
    //rutas para ver 
    Route::get('/tareas-cargadas', [TareaCargadaController::class, 'listarTareasCargadas'])->name('tareas.cargadas');
    Route::put('/tareas-cargadas/{id}', [TareaCargadaController::class, 'editarTareaCargada'])->name('tareas.cargadas.editar');
    Route::delete('/tareas-cargadas/{id}', [TareaCargadaController::class, 'eliminarTareaCargada'])->name('tareas.cargadas.eliminar');
    Route::post('/tareas/procesar', [TareaCargadaController::class, 'procesarTareasDesdeCargadas'])->name('tareas.cargadas.procesar');
    

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/vencimientos', [ObligacionesController::class, 'index'])->name('vencimientos.index');
    Route::patch('/vencimientos/{id}/completar', [ObligacionesController::class, 'marcarCompletado'])->name('vencimientos.marcar-completado');
    Route::post('/vencimientos/generar', [ObligacionesController::class, 'generarManual'])->name('vencimientos.generar');
    Route::post('/clientes/{cliente}/obligacion', [ObligacionesController::class, 'crearParaCliente'])->name('clientes.obligacion.store');
    Route::put('/obligaciones/{obligacion}', [ObligacionesController::class, 'actualizarObligacion'])->name('obligaciones.update');
    Route::delete('/obligaciones/{obligacion}', [ObligacionesController::class, 'eliminarObligacion'])->name('obligaciones.destroy');
    Route::patch('/obligaciones/{id}/anular', [ObligacionesController::class, 'anularObligacion'])->name('obligaciones.anular');
    Route::get('/api/tipos-por-regimen/{regimen}', [ObligacionesController::class, 'tiposPorRegimen'])->name('api.tipos-por-regimen');
    Route::get('/api/catalogo-servicios', [ObligacionesController::class, 'catalogoServicios'])->name('api.catalogo-servicios');
    Route::get('/api/clientes/buscar', [ClienteController::class, 'buscar'])->name('api.clientes.buscar');

    // Administración: regímenes, catálogo y tipos de obligación
    Route::resource('regimenes', RegimenController::class)->except(['show'])->parameters(['regimenes' => 'regimen']);
    Route::resource('tipos-obligacion', TipoObligacionController::class)->only(['index', 'create', 'store', 'update', 'destroy']);
    Route::get('/catalogo-servicios', [CatalogoServicioController::class, 'index'])->name('catalogo.index');
    Route::post('/catalogo-servicios/{catalogoServicio}/toggle-obligacion', [CatalogoServicioController::class, 'toggleObligacion'])->name('catalogo.toggleObligacion');
    Route::post('/catalogo-servicios/{id}/toggle-activo', [CatalogoServicioController::class, 'toggleActivo'])->name('catalogo.toggleActivo');
    Route::delete('/catalogo-servicios/{id}/destroy', [CatalogoServicioController::class, 'destroy'])->name('catalogo.destroy');
    Route::get('/catalogo-servicios/create', [CatalogoServicioController::class, 'create'])->name('catalogo.create');
    Route::post('/catalogo-servicios', [CatalogoServicioController::class, 'store'])->name('catalogo.store');
    Route::get('/catalogo-servicios/{id}/edit', [CatalogoServicioController::class, 'edit'])->name('catalogo.edit');
    Route::put('/catalogo-servicios/{id}', [CatalogoServicioController::class, 'update'])->name('catalogo.update');

    Route::resource('facturas', FacturaController::class);

    //reportes excel
    Route::get('/reporte/excel-con-pagos', [ReporteController::class, 'exportarExcelConPagos'])->name('tareas.excelConPagos');
    Route::get('/reporte/exportar-por-fecha-cumplida', [ReporteController::class, 'exportarExcelPorFechaCumplida'])->name('tareas.exportarPorFechaCumplida');


});




//app y home 
Route::middleware('auth')->group(function () {
    Route::get('/app', [HomeController::class, 'index'])->name('app');
});
