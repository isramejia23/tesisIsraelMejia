<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqNivelacionService
{
    /**
     * Llama a la IA para que genere las sugerencias de redistribución y el diagnóstico.
     * PHP completará con greedy cualquier sobrecarga que la IA no haya resuelto.
     *
     * @return array|null  ['sugerencias' => [...], 'resumen' => string] | null en error
     */
    public function generarSugerencias(array $metricas, array $tareasMovibles, float $umbral, float $promedio): ?array
    {
        $prompt = $this->construirPrompt($metricas, $tareasMovibles, $umbral, $promedio);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.groq.api_key'),
                'Content-Type'  => 'application/json',
            ])
            ->timeout(90)
            ->post(config('services.groq.url'), [
                'model'           => config('services.groq.model'),
                'temperature'     => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages'        => [
                    [
                        'role'    => 'system',
                        'content' => 'Eres un sistema experto en optimización de carga laboral para una firma contable. ' .
                                     'Respondes ÚNICAMENTE con JSON válido y exacto, sin texto adicional.',
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

            if (!$response->successful()) {
                Log::error('Groq API error: ' . $response->body());
                return null;
            }

            $contenido = $response->json('choices.0.message.content');
            $datos     = json_decode($contenido, true);

            if (!isset($datos['sugerencias'])) {
                Log::error('Groq respuesta sin sugerencias: ' . $contenido);
                return null;
            }

            $sugerencias = $datos['sugerencias'] ?? [];
            $diagnostico = $datos['diagnostico'] ?? '';

            // Si el modelo no generó diagnóstico (ocurre cuando hay muchas sugerencias),
            // hacemos una segunda llamada corta solo para el texto
            if (empty($diagnostico)) {
                $diagnostico = $this->generarDiagnostico($metricas, $umbral, $promedio)
                    ?? 'Se detectaron asesores con sobrecarga. Se generaron sugerencias de redistribución.';
            }

            return [
                'sugerencias' => $sugerencias,
                'resumen'     => $diagnostico,
            ];

        } catch (\Exception $e) {
            Log::error('Groq excepción: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Pide a la IA solo el diagnóstico textual (fallback cuando no hay sobrecargados).
     */
    public function generarDiagnostico(array $metricas, float $umbral, float $promedio): ?string
    {
        $prompt = $this->construirPromptDiagnostico($metricas, $umbral, $promedio);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.groq.api_key'),
                'Content-Type'  => 'application/json',
            ])
            ->timeout(60)
            ->post(config('services.groq.url'), [
                'model'           => config('services.groq.model'),
                'temperature'     => 0.3,
                'response_format' => ['type' => 'json_object'],
                'messages'        => [
                    [
                        'role'    => 'system',
                        'content' => 'Eres un analista de recursos humanos para una firma contable ecuatoriana. ' .
                                     'Respondes ÚNICAMENTE con JSON válido, sin texto adicional.',
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

            if (!$response->successful()) {
                return null;
            }

            $contenido = $response->json('choices.0.message.content');
            $datos     = json_decode($contenido, true);

            return $datos['diagnostico'] ?? null;

        } catch (\Exception $e) {
            Log::error('Groq excepción: ' . $e->getMessage());
            return null;
        }
    }

    private function construirPrompt(array $metricas, array $tareasMovibles, float $umbral, float $promedio): string
    {
        $promedioFmt = number_format($promedio, 1);

        // Receptores: asesores que pueden absorber carga (bajo el umbral)
        // puede_recibir = promedio - carga_actual → cuánto falta para llegar al equilibrio
        $receptores = collect($metricas)
            ->where('sobrecargado', false)
            ->map(fn($m) => [
                'asesor_id'     => $m['asesor_id'],
                'carga_actual'  => (int) round($m['carga_puntos']),
                'puede_recibir' => (int) max(0, round($promedio - $m['carga_puntos'])),
            ])
            ->filter(fn($r) => $r['puede_recibir'] > 0)
            ->sortByDesc('puede_recibir')
            ->values();

        // Emisores: asesores sobrecargados con cuánto deben liberar
        $emisores = collect($metricas)
            ->where('sobrecargado', true)
            ->map(fn($m) => [
                'asesor_id'    => $m['asesor_id'],
                'carga_actual' => (int) round($m['carga_puntos']),
                'debe_liberar' => (int) max(0, round($m['carga_puntos'] - $promedio)),
            ])
            ->values();

        $totalPorLiberar = $emisores->sum('debe_liberar');
        $totalCapacidad  = $receptores->sum('puede_recibir');

        // Construir tablas en texto plano (más fácil de procesar para el LLM)
        $tablaEmisores = "asesor_id | carga_actual | debe_liberar\n";
        $tablaEmisores .= str_repeat('-', 45) . "\n";
        foreach ($emisores as $e) {
            $tablaEmisores .= "{$e['asesor_id']} | {$e['carga_actual']} | {$e['debe_liberar']}\n";
        }
        $tablaEmisores .= "TOTAL debe liberar: {$totalPorLiberar} pts\n";

        $tablaReceptores = "asesor_id | carga_actual | puede_recibir\n";
        $tablaReceptores .= str_repeat('-', 45) . "\n";
        foreach ($receptores as $r) {
            $tablaReceptores .= "{$r['asesor_id']} | {$r['carga_actual']} | {$r['puede_recibir']}\n";
        }
        $tablaReceptores .= "TOTAL capacidad disponible: {$totalCapacidad} pts\n";

        // Solo enviar las tareas necesarias para cubrir lo que hay que liberar (+ 50% margen)
        // máximo 60 tareas para no saturar el contexto
        $puntosAcum       = 0;
        $tareasNecesarias = [];
        foreach ($tareasMovibles as $t) {
            if ($puntosAcum >= $totalPorLiberar * 1.5) break;
            if (count($tareasNecesarias) >= 60) break;
            $tareasNecesarias[] = $t;
            $puntosAcum        += $t['puntos'];
        }

        $tablaTareas = "tarea_id | asesor_origen_id | puntos\n";
        $tablaTareas .= str_repeat('-', 40) . "\n";
        foreach ($tareasNecesarias as $t) {
            $tablaTareas .= "{$t['tarea_id']} | {$t['asesor_actual_id']} | {$t['puntos']}\n";
        }

        $emisoresIds = $emisores->pluck('asesor_id')->join(', ');

        return <<<PROMPT
Eres un optimizador de carga laboral. Redistribuye tareas de asesores sobrecargados a receptores disponibles siguiendo el algoritmo paso a paso.

## OBJETIVO
Promedio objetivo del equipo: {$promedioFmt} pts
Cada asesor emisor debe liberar pts hasta llegar a {$promedioFmt}.
Cada asesor receptor puede absorber pts hasta llegar a {$promedioFmt}.

## ASESORES EMISORES (sobrecargados — IDs: {$emisoresIds})
{$tablaEmisores}

## ASESORES RECEPTORES (con espacio disponible, ordenados de mayor a menor capacidad)
La columna "puede_recibir" indica exactamente cuántos pts puede absorber cada uno para llegar al promedio.
{$tablaReceptores}

## TAREAS A REDISTRIBUIR (ya ordenadas de mayor a menor peso)
Todas pertenecen a asesores emisores.
{$tablaTareas}

## ALGORITMO — SIGUE ESTOS PASOS EN ORDEN:

Mantén contadores internos:
- liberado[asesor_id] = 0 para cada emisor (cuántos pts ya se movieron de ese emisor)
- recibido[asesor_id] = 0 para cada receptor (cuántos pts ya se asignaron a ese receptor)

Para cada tarea de la lista (en orden):
  PASO 1: Si liberado[asesor_origen] >= debe_liberar[asesor_origen] → SALTAR esta tarea (el emisor ya llegó al promedio).
  PASO 2: Buscar el receptor con mayor (puede_recibir - recibido[receptor]) que sea >= puntos de la tarea.
  PASO 3: Si existe ese receptor:
    - Agregar la tarea a sugerencias con asesor_destino_id = ese receptor.
    - Incrementar recibido[receptor] += puntos de la tarea.
    - Incrementar liberado[asesor_origen] += puntos de la tarea.
  PASO 4: Si NO existe ningún receptor con capacidad suficiente → OMITIR la tarea.

Terminar cuando todos los emisores hayan liberado sus pts o se acaben las tareas.

## VALIDACIÓN FINAL (antes de escribir el JSON)
- Para cada receptor: recibido[receptor] <= puede_recibir[receptor]. Si no, elimina las últimas sugerencias de ese receptor hasta cumplir el límite.
- Para cada emisor: liberado[emisor] <= debe_liberar[emisor].

## RESPUESTA — SOLO este JSON, sin texto extra:
{
  "sugerencias": [
    {"tarea_id": 123, "asesor_origen_id": 5, "asesor_destino_id": 10, "puntos": 8, "justificacion": "equilibrar carga"},
    ...
  ]
}
PROMPT;
    }

    private function construirPromptDiagnostico(array $metricas, float $umbral, float $promedio): string
    {
        $totalAsesores     = count($metricas);
        $sobrecargados     = collect($metricas)->where('sobrecargado', true);
        $cantSobrecargados = $sobrecargados->count();
        $maxCarga          = $sobrecargados->max('carga_puntos') ?? 0;
        $excedente         = round($maxCarga - $promedio, 1);

        $umbralFmt   = number_format($umbral, 1);
        $promedioFmt = number_format($promedio, 1);

        return <<<PROMPT
Analiza el estado de carga laboral de un equipo de {$totalAsesores} asesores contables y escribe un diagnóstico breve (2-3 oraciones) en español.

- Promedio del equipo: {$promedioFmt} pts
- Umbral de sobrecarga: {$umbralFmt} pts
- Asesores sobrecargados: {$cantSobrecargados} de {$totalAsesores}
- Carga máxima detectada: {$maxCarga} pts (excede el promedio en {$excedente} pts)

Describe el nivel de desequilibrio, el riesgo para la calidad del servicio, y si la situación requiere atención inmediata. No menciones nombres ni acciones futuras.

Responde SOLO con este JSON:
{"diagnostico": "texto aquí"}
PROMPT;
    }
}
