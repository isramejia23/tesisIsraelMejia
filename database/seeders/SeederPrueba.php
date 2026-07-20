<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Cliente;
use App\Models\Regimen;
use App\Models\CatalogoServicio;
use App\Models\Obligacion;
use App\Models\Factura;
use App\Models\Tarea;
use Carbon\Carbon;

/**
 * Seeder de prueba con datos realistas basados en la normativa tributaria ecuatoriana.
 *
 * Ejecutar DESPUÉS de migrate:fresh --seed:
 *   php artisan db:seed --class=SeederPrueba
 *
 * Escenario creado:
 *   - 2 asesores con cargas desbalanceadas (para probar nivelación IA)
 *   - 8 clientes en distintos regímenes tributarios del SRI
 *   - Obligaciones de feb/mar/abr 2026 según normativa
 *   - Tareas pendientes que muestran la acumulación en el asesor sobrecargado
 */
class SeederPrueba extends Seeder
{
    /**
     * Normativa SRI Ecuador: 9no dígito del RUC/cédula → día de vencimiento mensual.
     */
    private const DIAS_POR_DIGITO = [
        1 => 10, 2 => 12, 3 => 14, 4 => 16,
        5 => 18, 6 => 20, 7 => 22, 8 => 24,
        9 => 26, 0 => 28,
    ];

    public function run(): void
    {
        // =====================================================================
        // ASESORES
        // =====================================================================
        $asesor1 = User::create([
            'nombre'   => 'María',
            'apellido' => 'Pérez',
            'email'    => 'maria.perez@firma.com',
            'codigo'   => 'C02',
            'password' => bcrypt('Password123@'),
            'estado'   => 'Activo',
        ]);

        // Asesor2 va a quedar sobrecargado (para demostrar la nivelación IA)
        $asesor2 = User::create([
            'nombre'   => 'Carlos',
            'apellido' => 'López',
            'email'    => 'carlos.lopez@firma.com',
            'codigo'   => 'C03',
            'password' => bcrypt('Password123@'),
            'estado'   => 'Activo',
        ]);

        // =====================================================================
        // REGÍMENES (ya cargados por DatabaseUpdateSeeder)
        // =====================================================================
        $regContable  = Regimen::where('nombre', 'Contable')->first();
        $regMensual   = Regimen::where('nombre', 'Mensual')->first();
        $regRimpe     = Regimen::where('nombre', 'Rimpe Emprendedor')->first();
        $regNegPop    = Regimen::where('nombre', 'Negocio Popular')->first();
        $regSemestral = Regimen::where('nombre', 'Semestral')->first();

        // =====================================================================
        // SERVICIOS DEL CATÁLOGO (referencias a los códigos reales del Excel)
        // =====================================================================
        $servImpRenta   = CatalogoServicio::where('codigo', '10017')->first(); // ASESORIA IMPUESTO A LA RENTA
        $servPlanIESS   = CatalogoServicio::where('codigo', '50002')->first(); // PLANILLA IESS HONORARIOS
        $servDecTercera = CatalogoServicio::where('codigo', '10056')->first(); // DECIMO TERCER SUELDO
        $servDecCuarta  = CatalogoServicio::where('codigo', '10057')->first(); // DECIMO CUARTO SUELDO
        $servIvaSem1    = CatalogoServicio::where('codigo', '10070')->first(); // IVA PRIMER SEMESTRE
        $servIvaSem2    = CatalogoServicio::where('codigo', '10071')->first(); // IVA SEGUNDO SEMESTRE

        // =====================================================================
        // CLIENTES
        // El 9no dígito de la cédula (índice 8) determina el día de vencimiento.
        // =====================================================================

        // --- Asesor 1 (María): 3 clientes, carga moderada
        //
        // Cliente 1: Grande — Obligado a llevar contabilidad
        // Cédula 1790001231 → índice 8 = '3' → dígito 3 → día 14
        $c1 = Cliente::create([
            'nombre_cliente'    => 'INDUSTRIAS ANDINAS S.A.',
            'cedula_cliente'    => '1790001231',
            'telefono_cliente'  => '0991234561',
            'email_cliente'     => 'industrias.andinas@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regContable?->id,
            'id_usuario'        => $asesor1->id,
            'estado'            => 'Activo',
            'actividad'         => 'Manufactura y comercialización de productos industriales',
            'fecha_firma'       => '2020-01-15',
            'fecha_facturacion' => '2020-02-01',
            'saldo'             => 0,
        ]);

        // Cliente 2: Mediano — Régimen mensual general
        // Cédula 0990001242 → índice 8 = '4' → dígito 4 → día 16
        $c2 = Cliente::create([
            'nombre_cliente'    => 'DISTRIBUIDORA EL COMERCIO CIA. LTDA.',
            'cedula_cliente'    => '0990001242',
            'telefono_cliente'  => '0987654321',
            'email_cliente'     => 'distribuidora.comercio@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regMensual?->id,
            'id_usuario'        => $asesor1->id,
            'estado'            => 'Activo',
            'actividad'         => 'Distribución mayorista de productos de consumo masivo',
            'fecha_firma'       => '2021-03-01',
            'fecha_facturacion' => '2021-04-01',
            'saldo'             => 150.00,
        ]);

        // Cliente 3: RIMPE Emprendedor — obligaciones semestrales + IR anual
        // Cédula 1310001255 → índice 8 = '5' → dígito 5 → día 18
        $c3 = Cliente::create([
            'nombre_cliente'    => 'ANDREA SALAZAR TORRES',
            'cedula_cliente'    => '1310001255',
            'telefono_cliente'  => '0998765432',
            'email_cliente'     => 'andrea.salazar@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regRimpe?->id,
            'id_usuario'        => $asesor1->id,
            'estado'            => 'Activo',
            'actividad'         => 'Diseño gráfico y publicidad digital',
            'fecha_firma'       => '2022-06-01',
            'fecha_facturacion' => '2022-07-01',
            'saldo'             => 0,
        ]);

        // --- Asesor 2 (Carlos): 5 clientes, sobrecargado con muchas tareas pendientes
        //
        // Cliente 4: Pequeño — Negocio Popular
        // Cédula 0610001266 → índice 8 = '6' → dígito 6 → día 20
        $c4 = Cliente::create([
            'nombre_cliente'    => 'JUAN MORALES VEGA',
            'cedula_cliente'    => '0610001266',
            'telefono_cliente'  => '0976543210',
            'email_cliente'     => 'juan.morales@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regNegPop?->id,
            'id_usuario'        => $asesor2->id,
            'estado'            => 'Activo',
            'actividad'         => 'Venta de comida típica — puesto de mercado',
            'fecha_firma'       => '2023-01-10',
            'fecha_facturacion' => '2023-02-01',
            'saldo'             => 0,
        ]);

        // Cliente 5: Pequeño — Negocio Popular
        // Cédula 1410001277 → índice 8 = '7' → dígito 7 → día 22
        $c5 = Cliente::create([
            'nombre_cliente'    => 'ROSA QUISPE LLANGARI',
            'cedula_cliente'    => '1410001277',
            'telefono_cliente'  => '0965432109',
            'email_cliente'     => 'rosa.quispe@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regNegPop?->id,
            'id_usuario'        => $asesor2->id,
            'estado'            => 'Activo',
            'actividad'         => 'Artesanía textil — tejidos y bordados',
            'fecha_firma'       => '2023-03-15',
            'fecha_facturacion' => '2023-04-01',
            'saldo'             => 0,
        ]);

        // Cliente 6: Mediano — Semestral (microempresa IVA semestral)
        // Cédula 0910001288 → índice 8 = '8' → dígito 8 → día 24
        $c6 = Cliente::create([
            'nombre_cliente'    => 'FERRETERÍA LA UNIÓN',
            'cedula_cliente'    => '0910001288',
            'telefono_cliente'  => '0954321098',
            'email_cliente'     => 'ferreteria.union@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regSemestral?->id,
            'id_usuario'        => $asesor2->id,
            'estado'            => 'Activo',
            'actividad'         => 'Venta de materiales de construcción y ferretería',
            'fecha_firma'       => '2022-09-01',
            'fecha_facturacion' => '2022-10-01',
            'saldo'             => 75.00,
        ]);

        // Cliente 7: Grande — Obligado a llevar contabilidad (Carlos sobrecargado con este)
        // Cédula 1710001299 → índice 8 = '9' → dígito 9 → día 26
        $c7 = Cliente::create([
            'nombre_cliente'    => 'CONSTRUCTORA VEGA & ASOCIADOS S.A.',
            'cedula_cliente'    => '1710001299',
            'telefono_cliente'  => '0943210987',
            'email_cliente'     => 'constructora.vega@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regContable?->id,
            'id_usuario'        => $asesor2->id,
            'estado'            => 'Activo',
            'actividad'         => 'Construcción de obras civiles y venta de inmuebles',
            'fecha_firma'       => '2019-05-01',
            'fecha_facturacion' => '2019-06-01',
            'saldo'             => 320.00,
        ]);

        // Cliente 8: Pequeño — Negocio Popular
        // Cédula 1710001200 → índice 8 = '0' → dígito 0 → día 28
        $c8 = Cliente::create([
            'nombre_cliente'    => 'PEDRO GUAMÁN CALLE',
            'cedula_cliente'    => '1710001200',
            'telefono_cliente'  => '0932109876',
            'email_cliente'     => 'pedro.guaman@test.com',
            'password'          => bcrypt('Cliente123@'),
            'regimen_id'        => $regNegPop?->id,
            'id_usuario'        => $asesor2->id,
            'estado'            => 'Activo',
            'actividad'         => 'Transporte de carga liviana',
            'fecha_firma'       => '2024-01-20',
            'fecha_facturacion' => '2024-02-01',
            'saldo'             => 0,
        ]);

        // =====================================================================
        // OBLIGACIONES — 3 períodos: febrero, marzo, abril 2026
        // Normativa SRI: el día de vencimiento depende del 9no dígito del RUC.
        // =====================================================================
        $periodos = [
            ['mes' => 2, 'anio' => 2026, 'periodo' => '2026-02'],
            ['mes' => 3, 'anio' => 2026, 'periodo' => '2026-03'],
            ['mes' => 4, 'anio' => 2026, 'periodo' => '2026-04'],
        ];

        $dias = self::DIAS_POR_DIGITO;

        foreach ($periodos as $p) {
            $mes  = $p['mes'];
            $anio = $p['anio'];
            $per  = $p['periodo'];

            // feb y mar = pasados (algunos cumplidos, algunos atrasados)
            // abr = mes actual, todo pendiente
            $esPasado = $mes < 4;

            // ── C1: INDUSTRIAS ANDINAS — mensual completo
            // Asesoría mensual por código real (10021=ene, 10022=feb, 10023=mar, 10024=abr)
            $codAse = strval(10020 + $mes);
            $servAse = CatalogoServicio::where('codigo', $codAse)->first();
            $diaC1 = $dias[$c1->digito ?? 1];

            if ($servAse) {
                $fv = Carbon::create($anio, $mes, min($diaC1, Carbon::create($anio, $mes)->daysInMonth));
                Obligacion::create([
                    'cliente_id'           => $c1->id_clientes,
                    'catalogo_servicio_id' => $servAse->id,
                    'periodicidad'         => 'mensual',
                    'dia_vencimiento'      => $diaC1,
                    'fecha_vencimiento'    => $fv,
                    'periodo'              => $per,
                    'estado'               => $esPasado ? 'completada' : 'pendiente',
                    'completado_en'        => $esPasado ? $fv->copy()->subDays(2) : null,
                    'generado_en'          => now(),
                ]);
            }

            // Planilla IESS — día fijo 15 cada mes (normativa IESS Ecuador)
            if ($servPlanIESS) {
                $fvIESS = Carbon::create($anio, $mes, 15);
                Obligacion::create([
                    'cliente_id'           => $c1->id_clientes,
                    'catalogo_servicio_id' => $servPlanIESS->id,
                    'periodicidad'         => 'mensual',
                    'dia_vencimiento'      => 15,
                    'fecha_vencimiento'    => $fvIESS,
                    'periodo'              => $per,
                    'estado'               => $esPasado ? 'completada' : 'pendiente',
                    'completado_en'        => $esPasado ? $fvIESS->copy()->subDays(3) : null,
                    'generado_en'          => now(),
                ]);
            }

            // Décima Tercera — solo marzo, día 24 (normativa MRL Ecuador)
            if ($mes === 3 && $servDecTercera) {
                Obligacion::create([
                    'cliente_id'           => $c1->id_clientes,
                    'catalogo_servicio_id' => $servDecTercera->id,
                    'periodicidad'         => 'anual',
                    'dia_vencimiento'      => 24,
                    'fecha_vencimiento'    => Carbon::create($anio, 3, 24),
                    'periodo'              => $per,
                    'estado'              => 'completada',
                    'completado_en'        => Carbon::create($anio, 3, 20),
                    'generado_en'          => now(),
                ]);
            }

            // Décima Cuarta — solo abril, día 15 (Sierra/Oriente — normativa MRL)
            if ($mes === 4 && $servDecCuarta) {
                Obligacion::create([
                    'cliente_id'           => $c1->id_clientes,
                    'catalogo_servicio_id' => $servDecCuarta->id,
                    'periodicidad'         => 'anual',
                    'dia_vencimiento'      => 15,
                    'fecha_vencimiento'    => Carbon::create($anio, 4, 15),
                    'periodo'              => $per,
                    'estado'              => 'pendiente',
                    'generado_en'          => now(),
                ]);
            }

            // ── C2: DISTRIBUIDORA EL COMERCIO — mensual
            $codAse2 = strval(10020 + $mes);
            $servAse2 = CatalogoServicio::where('codigo', $codAse2)->first();
            $diaC2 = $dias[$c2->digito ?? 1];

            if ($servAse2) {
                $fv2 = Carbon::create($anio, $mes, min($diaC2, Carbon::create($anio, $mes)->daysInMonth));
                // Febrero cumplido, marzo atrasado (no vino), abril pendiente
                Obligacion::create([
                    'cliente_id'           => $c2->id_clientes,
                    'catalogo_servicio_id' => $servAse2->id,
                    'periodicidad'         => 'mensual',
                    'dia_vencimiento'      => $diaC2,
                    'fecha_vencimiento'    => $fv2,
                    'periodo'              => $per,
                    'estado'               => $mes === 2 ? 'completada' : 'pendiente',
                    'completado_en'        => $mes === 2 ? $fv2->copy()->subDays(1) : null,
                    'generado_en'          => now(),
                ]);
            }

            // ── C7: CONSTRUCTORA VEGA — asesor2 acumulando obligaciones
            $codAse7 = strval(10020 + $mes);
            $servAse7 = CatalogoServicio::where('codigo', $codAse7)->first();
            $diaC7 = $dias[$c7->digito ?? 1];

            if ($servAse7) {
                $fv7 = Carbon::create($anio, $mes, min($diaC7, Carbon::create($anio, $mes)->daysInMonth));
                Obligacion::create([
                    'cliente_id'           => $c7->id_clientes,
                    'catalogo_servicio_id' => $servAse7->id,
                    'periodicidad'         => 'mensual',
                    'dia_vencimiento'      => $diaC7,
                    'fecha_vencimiento'    => $fv7,
                    'periodo'              => $per,
                    // Febrero cumplido, marzo y abril pendientes (acumulación)
                    'estado'               => $mes === 2 ? 'completada' : 'pendiente',
                    'completado_en'        => $mes === 2 ? $fv7->copy()->subDays(2) : null,
                    'generado_en'          => now(),
                ]);
            }

            if ($servPlanIESS) {
                $fvIESS7 = Carbon::create($anio, $mes, 15);
                Obligacion::create([
                    'cliente_id'           => $c7->id_clientes,
                    'catalogo_servicio_id' => $servPlanIESS->id,
                    'periodicidad'         => 'mensual',
                    'dia_vencimiento'      => 15,
                    'fecha_vencimiento'    => $fvIESS7,
                    'periodo'              => $per,
                    'estado'               => $mes === 2 ? 'completada' : 'pendiente',
                    'completado_en'        => $mes === 2 ? $fvIESS7->copy()->subDays(3) : null,
                    'generado_en'          => now(),
                ]);
            }
        }

        // ── C3: ANDREA SALAZAR — RIMPE Emprendedor
        // Cuota IVA semestral (normativa SRI: enero y julio)
        if ($servIvaSem1) {
            Obligacion::create([
                'cliente_id'           => $c3->id_clientes,
                'catalogo_servicio_id' => $servIvaSem1->id,
                'periodicidad'         => 'semestral',
                'dia_vencimiento'      => $dias[$c3->digito ?? 1],
                'fecha_vencimiento'    => Carbon::create(2026, 1, $dias[$c3->digito ?? 1]),
                'periodo'              => '2026-S1',
                'estado'               => 'completada',
                'completado_en'        => Carbon::create(2026, 1, 15),
                'generado_en'          => now(),
            ]);
        }
        if ($servIvaSem2) {
            Obligacion::create([
                'cliente_id'           => $c3->id_clientes,
                'catalogo_servicio_id' => $servIvaSem2->id,
                'periodicidad'         => 'semestral',
                'dia_vencimiento'      => $dias[$c3->digito ?? 1],
                'fecha_vencimiento'    => Carbon::create(2026, 7, $dias[$c3->digito ?? 1]),
                'periodo'              => '2026-S2',
                'estado'               => 'pendiente',
                'generado_en'          => now(),
            ]);
        }
        // IR anual RIMPE Emprendedor — vence en marzo (normativa SRI)
        if ($servImpRenta) {
            Obligacion::create([
                'cliente_id'           => $c3->id_clientes,
                'catalogo_servicio_id' => $servImpRenta->id,
                'periodicidad'         => 'anual',
                'dia_vencimiento'      => $dias[$c3->digito ?? 1],
                'fecha_vencimiento'    => Carbon::create(2026, 3, $dias[$c3->digito ?? 1]),
                'periodo'              => '2026',
                'estado'               => 'completada',
                'completado_en'        => Carbon::create(2026, 3, 14),
                'generado_en'          => now(),
            ]);
        }

        // ── C4, C5, C8: Negocio Popular — cuota anual RIMPE (vence en marzo normativa SRI)
        foreach ([$c4, $c5, $c8] as $c) {
            if ($servImpRenta) {
                $dia = $dias[$c->digito ?? 1];
                Obligacion::create([
                    'cliente_id'           => $c->id_clientes,
                    'catalogo_servicio_id' => $servImpRenta->id,
                    'periodicidad'         => 'anual',
                    'dia_vencimiento'      => $dia,
                    'fecha_vencimiento'    => Carbon::create(2026, 3, $dia),
                    'periodo'              => '2026',
                    'estado'               => 'completada',
                    'completado_en'        => Carbon::create(2026, 3, max(1, $dia - 2)),
                    'generado_en'          => now(),
                ]);
            }
        }

        // ── C6: FERRETERÍA LA UNIÓN — semestral (microempresa — IVA semestral)
        if ($servIvaSem1) {
            Obligacion::create([
                'cliente_id'           => $c6->id_clientes,
                'catalogo_servicio_id' => $servIvaSem1->id,
                'periodicidad'         => 'semestral',
                'dia_vencimiento'      => $dias[$c6->digito ?? 1],
                'fecha_vencimiento'    => Carbon::create(2026, 1, $dias[$c6->digito ?? 1]),
                'periodo'              => '2026-S1',
                'estado'               => 'completada',
                'completado_en'        => Carbon::create(2026, 1, 22),
                'generado_en'          => now(),
            ]);
        }
        if ($servIvaSem2) {
            Obligacion::create([
                'cliente_id'           => $c6->id_clientes,
                'catalogo_servicio_id' => $servIvaSem2->id,
                'periodicidad'         => 'semestral',
                'dia_vencimiento'      => $dias[$c6->digito ?? 1],
                'fecha_vencimiento'    => Carbon::create(2026, 7, $dias[$c6->digito ?? 1]),
                'periodo'              => '2026-S2',
                'estado'               => 'pendiente',
                'generado_en'          => now(),
            ]);
        }

        // =====================================================================
        // TAREAS (simulando importaciones del Excel de facturación)
        // Escenario: asesor2 acumula tareas pendientes → activa la nivelación IA
        // =====================================================================

        // --- Asesor 1: facturas febrero (ya completadas)
        $fac1 = Factura::create([
            'numero_factura'  => 'FAC-2026-001',
            'fecha_factura'   => '2026-02-05',
            'cliente_id'      => $c1->id_clientes,
            'total_factura'   => 250.00,
            'saldo_pendiente' => 0,
            'estado_pago'     => 'Pagado',
        ]);
        $obC1Feb = Obligacion::where('cliente_id', $c1->id_clientes)->where('periodo', '2026-02')->first();
        Tarea::create([
            'id_clientes'     => $c1->id_clientes,
            'id_usuario'      => $asesor1->id,
            'id_factura'      => $fac1->id_facturas,
            'obligacion_id'   => $obC1Feb?->id,
            'codigo_servicio' => '10022',
            'fecha_limite'    => $obC1Feb?->fecha_vencimiento,
            'numero_factura'  => 'FAC-2026-001',
            'fecha_facturada' => '2026-02-05',
            'nombre'          => 'ASESORIA FEBRERO N/C',
            'estado'          => 'Cumplida',
            'fecha_cumplida'  => '2026-02-12',
            'cantidad'        => 1,
            'precio_unitario' => 250.00,
            'total'           => 250.00,
        ]);

        // --- Asesor 2: facturas de marzo y abril pendientes/acumuladas
        $fac7mar = Factura::create([
            'numero_factura'  => 'FAC-2026-010',
            'fecha_factura'   => '2026-03-04',
            'cliente_id'      => $c7->id_clientes,
            'total_factura'   => 680.00,
            'saldo_pendiente' => 680.00,
            'estado_pago'     => 'Pendiente',
        ]);

        $obC7Mar = Obligacion::where('cliente_id', $c7->id_clientes)->where('periodo', '2026-03')
            ->where('catalogo_servicio_id', '!=', $servPlanIESS?->id)->first();
        $obC7MarIESS = Obligacion::where('cliente_id', $c7->id_clientes)->where('periodo', '2026-03')
            ->where('catalogo_servicio_id', $servPlanIESS?->id)->first();

        Tarea::create([
            'id_clientes'     => $c7->id_clientes,
            'id_usuario'      => $asesor2->id,
            'id_factura'      => $fac7mar->id_facturas,
            'obligacion_id'   => $obC7Mar?->id,
            'codigo_servicio' => '10023',
            'fecha_limite'    => $obC7Mar?->fecha_vencimiento,
            'numero_factura'  => 'FAC-2026-010',
            'fecha_facturada' => '2026-03-04',
            'nombre'          => 'ASESORIA MARZO N/C',
            'estado'          => 'Pendiente',
            'cantidad'        => 1,
            'precio_unitario' => 450.00,
            'total'           => 450.00,
        ]);

        Tarea::create([
            'id_clientes'     => $c7->id_clientes,
            'id_usuario'      => $asesor2->id,
            'id_factura'      => $fac7mar->id_facturas,
            'obligacion_id'   => $obC7MarIESS?->id,
            'codigo_servicio' => '50002',
            'fecha_limite'    => $obC7MarIESS?->fecha_vencimiento,
            'numero_factura'  => 'FAC-2026-010',
            'fecha_facturada' => '2026-03-04',
            'nombre'          => 'PLANILLA IESS HONORARIOS MARZO',
            'estado'          => 'En Proceso',
            'cantidad'        => 1,
            'precio_unitario' => 230.00,
            'total'           => 230.00,
        ]);

        // Factura abril — asesor2 con constructora (tarea de alta complejidad acumulada)
        $fac7abr = Factura::create([
            'numero_factura'  => 'FAC-2026-020',
            'fecha_factura'   => '2026-04-02',
            'cliente_id'      => $c7->id_clientes,
            'total_factura'   => 580.00,
            'saldo_pendiente' => 580.00,
            'estado_pago'     => 'Pendiente',
        ]);

        $obC7Abr = Obligacion::where('cliente_id', $c7->id_clientes)->where('periodo', '2026-04')
            ->where('catalogo_servicio_id', '!=', $servPlanIESS?->id)->first();

        Tarea::create([
            'id_clientes'     => $c7->id_clientes,
            'id_usuario'      => $asesor2->id,
            'id_factura'      => $fac7abr->id_facturas,
            'obligacion_id'   => $obC7Abr?->id,
            'codigo_servicio' => '10024',
            'fecha_limite'    => $obC7Abr?->fecha_vencimiento,
            'numero_factura'  => 'FAC-2026-020',
            'fecha_facturada' => '2026-04-02',
            'nombre'          => 'ASESORIA ABRIL N/C',
            'estado'          => 'Pendiente',
            'cantidad'        => 1,
            'precio_unitario' => 350.00,
            'total'           => 350.00,
        ]);

        // Décima Cuarta para C1 — pendiente, vence en abril
        if ($servDecCuarta) {
            $fac1abr = Factura::create([
                'numero_factura'  => 'FAC-2026-021',
                'fecha_factura'   => '2026-04-03',
                'cliente_id'      => $c1->id_clientes,
                'total_factura'   => 180.00,
                'saldo_pendiente' => 180.00,
                'estado_pago'     => 'Pendiente',
            ]);
            $obDecC = Obligacion::where('cliente_id', $c1->id_clientes)
                ->where('catalogo_servicio_id', $servDecCuarta->id)->first();
            Tarea::create([
                'id_clientes'     => $c1->id_clientes,
                'id_usuario'      => $asesor1->id,
                'id_factura'      => $fac1abr->id_facturas,
                'obligacion_id'   => $obDecC?->id,
                'codigo_servicio' => '10057',
                'fecha_limite'    => Carbon::create(2026, 4, 15),
                'numero_factura'  => 'FAC-2026-021',
                'fecha_facturada' => '2026-04-03',
                'nombre'          => 'DECIMO CUARTO SUELDO XIV',
                'estado'          => 'Pendiente',
                'cantidad'        => 1,
                'precio_unitario' => 180.00,
                'total'           => 180.00,
            ]);
        }
    }
}
