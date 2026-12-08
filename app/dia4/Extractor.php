<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Verificador.php';

/**
 * Extractor con IA. SOLO propone: devuelve el JSON del esquema obligatorio.
 * No asigna estado ni vigencia (eso lo hace Verificador). Un unico reintento (VR-1).
 * Proveedor por defecto: Gemini con salida estructurada. Contingencia: Groq (PROVEEDOR_IA=groq).
 */
final class Extractor
{
    public int $llamadas = 0;

    public static function cargarPrompt(string $version): string
    {
        $md = (string) file_get_contents(__DIR__ . '/../../prompts/' . basename($version) . '.md');
        if (!preg_match('/<!-- INICIO_PROMPT -->(.*)<!-- FIN_PROMPT -->/s', $md, $m)) {
            throw new RuntimeException("El prompt $version no tiene marcas INICIO_PROMPT / FIN_PROMPT");
        }
        return trim($m[1]);
    }

    /** Esquema de salida para Gemini (mismo que la seccion 3.1 del Documento 4). */
    public static function esquemaGemini(): array
    {
        $txt = ['type' => 'STRING'];
        return [
            'type' => 'OBJECT',
            'properties' => [
                'afirmaciones' => ['type' => 'ARRAY', 'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'sujeto_tipo'   => ['type' => 'STRING', 'enum' => Verificador::SUJETOS],
                        'sujeto'        => $txt,
                        'atributo'      => ['type' => 'STRING', 'enum' => Verificador::ATRIBUTOS],
                        'valor'         => $txt,
                        'texto_literal' => $txt,
                        'idioma'        => ['type' => 'STRING', 'enum' => ['es', 'en']],
                        'traduccion_es' => ['type' => 'STRING', 'nullable' => true],
                        'es_inferencia' => ['type' => 'BOOLEAN'],
                        'es_vacante'    => ['type' => 'BOOLEAN'],
                    ],
                    'required' => Verificador::CAMPOS,
                ]],
                'instrucciones_detectadas' => ['type' => 'ARRAY', 'items' => $txt],
            ],
            'required' => ['afirmaciones', 'instrucciones_detectadas'],
        ];
    }

    /** @return array respuesta ya validada contra el esquema (VR-1) */
    public function extraer(string $textoFuente, string $idioma = 'es'): array
    {
        $prompt = self::cargarPrompt(env('PROMPT_VERSION', 'extractor_v1'));
        $ultimoError = '';
        for ($intento = 1; $intento <= 2; $intento++) {          // 1 llamada + 1 reintento, sin bucles
            $crudo = $this->llamar($prompt, $textoFuente, $idioma);
            $r = json_decode($crudo, true);
            $errores = Verificador::validarEsquema($r);
            if ($errores === []) { return $r; }
            $ultimoError = implode('; ', $errores);
        }
        throw new RuntimeException('VR-1: la respuesta no cumple el esquema tras el reintento: ' . $ultimoError);
    }

    private function llamar(string $prompt, string $texto, string $idioma): string
    {
        $this->llamadas++;
        $usuario = "Idioma de la fuente: $idioma\n<<<FUENTE\n$texto\nFUENTE>>>";
        return env('PROVEEDOR_IA', 'gemini') === 'groq'
            ? $this->groq($prompt, $usuario)
            : $this->gemini($prompt, $usuario);
    }

    private function gemini(string $prompt, string $usuario): string
    {
        $modelo = env('GEMINI_MODEL', 'gemini-2.5-flash');
        $cuerpo = [
            'systemInstruction' => ['parts' => [['text' => $prompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $usuario]]]],
            'generationConfig' => [
                'temperature' => 0,
                'responseMimeType' => 'application/json',
                'responseSchema' => self::esquemaGemini(),
            ],
        ];
        $resp = $this->post(
            "https://generativelanguage.googleapis.com/v1beta/models/$modelo:generateContent",
            ['Content-Type: application/json', 'x-goog-api-key: ' . env('GEMINI_API_KEY')],
            $cuerpo
        );
        $j = json_decode($resp, true);
        return (string) ($j['candidates'][0]['content']['parts'][0]['text'] ?? '');
    }

    private function groq(string $prompt, string $usuario): string
    {
        $esquema = json_encode(self::esquemaGemini(), JSON_UNESCAPED_UNICODE);
        $cuerpo = [
            'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $prompt . "\n\nResponde SOLO con un JSON que cumpla este esquema (tipos OpenAPI):\n" . $esquema],
                ['role' => 'user', 'content' => $usuario],
            ],
        ];
        $resp = $this->post(
            'https://api.groq.com/openai/v1/chat/completions',
            ['Content-Type: application/json', 'Authorization: Bearer ' . env('GROQ_API_KEY')],
            $cuerpo
        );
        $j = json_decode($resp, true);
        return (string) ($j['choices'][0]['message']['content'] ?? '');
    }

    private function post(string $url, array $cabeceras, array $cuerpo): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_HTTPHEADER => $cabeceras, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => json_encode($cuerpo, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 60,
        ]);
        $r = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($r === false || $http >= 400) {
            throw new RuntimeException("Error de la API de IA (HTTP $http): " . substr((string) $r, 0, 300));
        }
        return (string) $r;
    }
}
