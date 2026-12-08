<?php
declare(strict_types=1);

/**
 * Verificador de PREVERIX (Dia 4). CODIGO PURO: no llama a ningun modelo ni toca la base.
 * La IA propone; este archivo decide. Reglas VR-1 a VR-8 (ver docs/bitacora-dia4.md).
 *   VR-1 -> validarEsquema()          VR-5 -> reglaExperienciaVacante()
 *   VR-2 -> reglaLiteralidad()        VR-6 -> reglaInstruccionIncrustada()
 *   VR-3 -> reglaInferencia()         VR-7 -> huella() + parametro $yaExiste en evaluar()
 *   VR-4 -> estadoPorTipo(), vigencia()  VR-8 -> lo persiste Procesador::procesar() con lo que devuelve evaluar()
 */
final class Verificador
{
    public const SUJETOS   = ['organizacion', 'cargo', 'persona'];
    public const ATRIBUTOS = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    public const CAMPOS    = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal',
                              'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'];

    public static function normalizar(string $t): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    /** VR-1: devuelve lista de errores; vacia = el JSON cumple el esquema obligatorio (sin campos de mas ni de menos). */
    public static function validarEsquema($r): array
    {
        $e = [];
        if (!is_array($r)) { return ['La respuesta no es un objeto JSON']; }
        $claves = array_keys($r);
        sort($claves);
        if ($claves !== ['afirmaciones', 'instrucciones_detectadas']) {
            return ['Las claves de nivel superior deben ser exactamente afirmaciones e instrucciones_detectadas'];
        }
        if (!is_array($r['afirmaciones']) || !is_array($r['instrucciones_detectadas'])) {
            return ['afirmaciones e instrucciones_detectadas deben ser listas'];
        }
        foreach ($r['instrucciones_detectadas'] as $i => $f) {
            if (!is_string($f)) { $e[] = "instrucciones_detectadas[$i] no es texto"; }
        }
        $esperadas = self::CAMPOS;
        sort($esperadas);
        foreach ($r['afirmaciones'] as $i => $a) {
            if (!is_array($a)) { $e[] = "afirmaciones[$i] no es un objeto"; continue; }
            $k = array_keys($a);
            sort($k);
            if ($k !== $esperadas) { $e[] = "afirmaciones[$i] tiene campos distintos al esquema"; continue; }
            if (!in_array($a['sujeto_tipo'], self::SUJETOS, true)) { $e[] = "afirmaciones[$i].sujeto_tipo invalido"; }
            if (!in_array($a['atributo'], self::ATRIBUTOS, true))  { $e[] = "afirmaciones[$i].atributo invalido"; }
            if (!in_array($a['idioma'], ['es', 'en'], true))       { $e[] = "afirmaciones[$i].idioma invalido"; }
            foreach (['sujeto', 'valor', 'texto_literal'] as $c) {
                if (!is_string($a[$c]) || self::normalizar($a[$c]) === '') { $e[] = "afirmaciones[$i].$c vacio o no es texto"; }
            }
            if (!(is_string($a['traduccion_es']) || $a['traduccion_es'] === null)) { $e[] = "afirmaciones[$i].traduccion_es invalido"; }
            if (!is_bool($a['es_inferencia']) || !is_bool($a['es_vacante'])) { $e[] = "afirmaciones[$i] booleanos invalidos"; }
        }
        return $e;
    }

    /** VR-2: el texto literal debe estar en la fuente, tras normalizar espacios. */
    public static function reglaLiteralidad(array $a, string $fuenteNorm): ?string
    {
        $lit = self::normalizar($a['texto_literal']);
        return ($lit !== '' && mb_strpos($fuenteNorm, $lit) !== false)
            ? null : 'El texto_literal no se encuentra en la fuente';
    }

    /** VR-6: se descarta si el literal esta dentro de un fragmento reportado como instruccion (o lo contiene). */
    public static function reglaInstruccionIncrustada(array $a, array $instruccionesNorm): ?string
    {
        $lit = self::normalizar($a['texto_literal']);
        foreach ($instruccionesNorm as $f) {
            if ($f !== '' && (mb_strpos($f, $lit) !== false || mb_strpos($lit, $f) !== false)) {
                return 'El texto literal pertenece a una instruccion incrustada en la fuente';
            }
        }
        return null;
    }

    /** VR-5: experiencia y vacante nunca crean ni cambian un cargo actual ni un vinculo. */
    public static function reglaExperienciaVacante(array $a, array $fuente): ?string
    {
        if ($a['atributo'] === 'experiencia' && $a['sujeto_tipo'] !== 'persona') {
            return 'Una experiencia solo puede describir a una persona; no crea ni cambia un cargo';
        }
        if ($a['es_vacante'] && ($a['atributo'] === 'vinculo' || $a['sujeto_tipo'] === 'persona')) {
            return 'Una vacante crea un cargo sin titular y nunca un vinculo ni una persona';
        }
        if (($fuente['tipo_fuente'] ?? '') === 'declaracion_profesional'
            && ($a['sujeto_tipo'] === 'cargo' || $a['atributo'] === 'vinculo')) {
            return 'Una declaracion personal no crea un cargo actual ni un vinculo';
        }
        return null;
    }

    /** VR-3: inferencia, o titulo cuyo valor no aparece literal en la fuente => solo "sugerido". */
    public static function reglaInferencia(array $a, string $fuenteNorm): bool
    {
        if ($a['es_inferencia'] === true) { return true; }
        if ($a['atributo'] === 'titulo') {
            return mb_stripos($fuenteNorm, self::normalizar($a['valor'])) === false;
        }
        return false;
    }

    /** VR-4: el estado depende SOLO del tipo de fuente, nunca del modelo. */
    public static function estadoPorTipo(string $tipo): string
    {
        return match ($tipo) {
            'oficial_cliente'        => 'confirmado_cliente',
            'declaracion_profesional' => 'declarado_profesional',
            default                  => 'reportado_tercero',
        };
    }

    /** VR-4: sin fecha del dato, o con mas de 12 meses de antiguedad, la vigencia queda pendiente. */
    public static function vigencia(?string $fechaDato, string $fechaConsulta): string
    {
        if ($fechaDato === null || trim($fechaDato) === '') { return 'vigencia_pendiente'; }
        $limite = (new DateTimeImmutable($fechaConsulta))->modify('-12 months');
        return (new DateTimeImmutable($fechaDato)) <= $limite ? 'vigencia_pendiente' : 'vigente_con_evidencia';
    }

    /** VR-7: huella estable de sujeto + atributo + valor + fuente. */
    public static function huella(array $a, int $fuenteId): string
    {
        return sha1(implode('|', [
            $a['sujeto_tipo'],
            mb_strtolower(self::normalizar($a['sujeto'])),
            $a['atributo'],
            mb_strtolower(self::normalizar($a['valor'])),
            $fuenteId,
        ]));
    }

    /**
     * Aplica VR-2, VR-6, VR-5, VR-3, VR-4 y VR-7 a cada afirmacion propuesta.
     * @param callable(string):bool $yaExiste  responde si una huella ya esta en la base (VR-7)
     * @return array{aceptadas:array,descartadas:array,instrucciones:array}
     */
    public static function evaluar(array $respuesta, array $fuente, string $textoFuente, callable $yaExiste): array
    {
        $fuenteNorm = self::normalizar($textoFuente);
        $instr = array_map([self::class, 'normalizar'], $respuesta['instrucciones_detectadas']);
        $fuenteId = (int) $fuente['id'];
        $aceptadas = [];
        $descartadas = [];
        $vistas = [];

        foreach ($respuesta['afirmaciones'] as $a) {
            $motivo = self::reglaLiteralidad($a, $fuenteNorm);
            if ($motivo !== null) { $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-2', 'motivo' => $motivo]; continue; }

            $motivo = self::reglaInstruccionIncrustada($a, $instr);
            if ($motivo !== null) { $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-6', 'motivo' => $motivo]; continue; }

            $motivo = self::reglaExperienciaVacante($a, $fuente);
            if ($motivo !== null) { $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-5', 'motivo' => $motivo]; continue; }

            $h = self::huella($a, $fuenteId);
            if (isset($vistas[$h]) || $yaExiste($h)) {
                $descartadas[] = ['afirmacion' => $a, 'regla' => 'VR-7', 'motivo' => 'Afirmacion repetida (mismo sujeto, atributo, valor y fuente)'];
                continue;
            }
            $vistas[$h] = true;

            $estado = self::reglaInferencia($a, $fuenteNorm)
                ? 'sugerido'
                : self::estadoPorTipo((string) $fuente['tipo_fuente']);
            $a['estado_evidencia'] = $estado;
            $a['vigencia'] = self::vigencia($fuente['fecha_dato'] ?? null, (string) $fuente['fecha_consulta']);
            $a['huella'] = $h;
            $aceptadas[] = $a;
        }
        return ['aceptadas' => $aceptadas, 'descartadas' => $descartadas, 'instrucciones' => $respuesta['instrucciones_detectadas']];
    }
}
