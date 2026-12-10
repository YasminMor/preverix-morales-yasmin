<?php
declare(strict_types=1);

class Auditor
{
    public const FRASE_CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

    public static function auditar(PDO $pdo, int $expedienteId = 1): array
    {
        // Obtener las 9 celdas ordenadas por familia y nivel
        $stmtCeldas = $pdo->prepare("
            SELECT id, familia_funcional, nivel, aplicabilidad, prioridad, estado_investigacion
            FROM celda_matriz
            WHERE expediente_id = ?
            ORDER BY FIELD(familia_funcional, 'Compras de bienes', 'Materiales y almacenes', 'Usuario técnico'),
                     FIELD(nivel, 'Gerencia', 'Jefatura / Superintendencia', 'Profesional')
        ");
        $stmtCeldas->execute([$expedienteId]);
        $celdas = $stmtCeldas->fetchAll(PDO::FETCH_ASSOC);

        $resultadosCeldas = [];
        $vacios = [];

        foreach ($celdas as $celda) {
            $celdaId = (int) $celda['id'];
            $familia = $celda['familia_funcional'];
            $nivel   = $celda['nivel'];
            $nombreCelda = "{$familia} × {$nivel}";

            // Contar cargos de esta celda
            $stmtCargos = $pdo->prepare("SELECT COUNT(*) FROM cargo WHERE celda_matriz_id = ?");
            $stmtCargos->execute([$celdaId]);
            $totalCargos = (int) $stmtCargos->fetchColumn();

            // Obtener afirmaciones vigentes (es_historico = 0) vinculadas a los cargos de esta celda
            $stmtAf = $pdo->prepare("
                SELECT a.id, a.estado_evidencia, a.vigencia, a.atributo, a.valor
                FROM afirmacion a
                INNER JOIN cargo c ON a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id
                WHERE c.celda_matriz_id = ? AND a.es_historico = 0
            ");
            $stmtAf->execute([$celdaId]);
            $afirmaciones = $stmtAf->fetchAll(PDO::FETCH_ASSOC);
            $totalAfirmaciones = count($afirmaciones);

            // Evaluación de los 5 estados exactos (Sección 3)
            $estadoAuditor = '';
            $motivo = '';
            $tareaCorrectiva = '';
            $esVacio = false;

            if (mb_strtolower(trim($celda['aplicabilidad'])) !== 'aplica') {
                $estadoAuditor = 'No aplica';
                $motivo = 'Celda marcada como no aplicable en la matriz.';
            } else {
                // Filtrar afirmaciones que no sean 'sin_hallazgos' y no estén desactualizadas
                $vigentes = array_filter($afirmaciones, static function ($a) {
                    return $a['estado_evidencia'] !== 'sin_hallazgos'
                        && $a['vigencia'] !== 'desactualizada';
                });

                if (count($vigentes) === 0) {
                    $estadoAuditor = 'Sin evidencia';
                    $esVacio = true;
                    $motivo = 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.';
                    $tareaCorrectiva = self::generarTarea($familia, $nivel, 'sin_evidencia');
                } else {
                    $tieneClienteOCorroborado = false;
                    $tieneTerceroOOficial = false;
                    $soloSugeridaOConflicto = true;

                    foreach ($vigentes as $af) {
                        $est = $af['estado_evidencia'];
                        $vig = $af['vigencia'];

                        if (in_array($est, ['confirmado_cliente', 'corroborado'], true) && $vig === 'vigente_con_evidencia') {
                            $tieneClienteOCorroborado = true;
                        }
                        if (in_array($est, ['publicado_oficial', 'fuente_unica'], true)) {
                            $tieneTerceroOOficial = true;
                        }
                        if (!in_array($est, ['sugerido', 'en_conflicto'], true)) {
                            $soloSugeridaOConflicto = false;
                        }
                    }

                    if ($tieneClienteOCorroborado) {
                        $estadoAuditor = 'Con evidencia del cliente';
                        $motivo = 'Existe al menos una afirmación confirmada por el cliente o corroborada con vigencia activa.';
                    } elseif ($soloSugeridaOConflicto) {
                        $estadoAuditor = 'Solo sugerida';
                        $esVacio = true;
                        $motivo = 'Todas las afirmaciones registradas están en estado sugerido o en conflicto.';
                        $tareaCorrectiva = self::generarTarea($familia, $nivel, 'solo_sugerida');
                    } elseif ($tieneTerceroOOficial) {
                        $estadoAuditor = 'Evidencia parcial';
                        $esVacio = true;
                        $motivo = 'Existen afirmaciones de fuentes públicas o únicas, pero ninguna confirmada por el cliente.';
                        $tareaCorrectiva = self::generarTarea($familia, $nivel, 'parcial');
                    } else {
                        // Caso residual con vigencia_pendiente
                        $estadoAuditor = 'Evidencia parcial';
                        $esVacio = true;
                        $motivo = 'La evidencia registrada tiene vigencia pendiente de confirmación del cliente.';
                        $tareaCorrectiva = self::generarTarea($familia, $nivel, 'parcial');
                    }
                }
            }

            $itemCelda = [
                'celda_id'           => $celdaId,
                'celda'              => $nombreCelda,
                'familia_funcional'  => $familia,
                'nivel'              => $nivel,
                'prioridad'          => $celda['prioridad'],
                'estado'             => $estadoAuditor,
                'es_vacio'           => $esVacio,
                'total_cargos'       => $totalCargos,
                'total_afirmaciones' => $totalAfirmaciones,
                'motivo'             => $motivo,
                'tarea_correctiva'   => $tareaCorrectiva,
            ];

            $resultadosCeldas[] = $itemCelda;

            if ($esVacio) {
                $vacios[] = [
                    'celda'            => $nombreCelda,
                    'estado'           => $estadoAuditor,
                    'motivo'           => $motivo,
                    'tarea_correctiva' => $tareaCorrectiva,
                ];
            }
        }

        $mensajeCierre = count($vacios) === 0
            ? self::FRASE_CIERRE
            : 'Se detectaron ' . count($vacios) . ' celdas con vacíos de evidencia que requieren investigación.';

        return [
            'expediente_id'  => $expedienteId,
            'fecha_auditoria'=> date('Y-m-d H:i:s'),
            'total_celdas'   => count($resultadosCeldas),
            'total_vacios'   => count($vacios),
            'mensaje_cierre' => $mensajeCierre,
            'celdas'         => $resultadosCeldas,
            'vacios'         => $vacios,
        ];
    }

    private static function generarTarea(string $familia, string $nivel, string $tipo): string
    {
        $prefijo = match ($tipo) {
            'sin_evidencia' => 'Buscar en el portal de proveedores y organigrama oficial',
            'solo_sugerida' => 'Verificar mediante canal oficial o consulta directa los cargos sugeridos en',
            default         => 'Solicitar validación o confirmación directa al cliente sobre',
        };

        return "{$prefijo} el área de {$familia} (nivel {$nivel}) para identificar al responsable de evaluación/compra de FRP.";
    }
}