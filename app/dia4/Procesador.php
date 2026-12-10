<?php
declare(strict_types=1);
require_once __DIR__ . '/Verificador.php';

/**
 * Orquesta: Verificador (decide) -> base (acepta) / registro de descartes (VR-8).
 * Crea cargos, personas y vinculos segun lo aceptado. Los codigos DEMO- se heredan de la fuente.
 */
/** Violacion de la regla de datos (INV-8); distinta de un error de base de datos. */
final class ReglaDatosException extends RuntimeException {}

final class Procesador
{
    public function __construct(private PDO $pdo) {}

    private function orgId(): int
    {
        $id = $this->pdo->query('SELECT id FROM organizacion ORDER BY id LIMIT 1')->fetchColumn();
        if (!$id) { throw new RuntimeException('Crea primero una organizacion (cliente)'); }
        return (int) $id;
    }

    public function fuente(int $id): array
    {
        $s = $this->pdo->prepare('SELECT * FROM fuente WHERE id = ?');
        $s->execute([$id]);
        $f = $s->fetch();
        if (!$f) { throw new RuntimeException('Fuente no encontrada'); }
        return $f;
    }

    /** @return array{aceptadas:array,descartadas:array,instrucciones:array} */
    public function procesar(array $fuente, string $texto, array $respuesta): array
    {
        $yaExiste = function (string $h): bool {
            $s = $this->pdo->prepare('SELECT 1 FROM afirmacion WHERE huella = ?');
            $s->execute([$h]);
            return (bool) $s->fetchColumn();
        };
        $res = Verificador::evaluar($respuesta, $fuente, $texto, $yaExiste);

        $this->pdo->beginTransaction();
        try {
            $finales = [];
            foreach ($res['aceptadas'] as $a) {
                try {
                    $this->aplicar($a, $fuente);
                    $finales[] = $a;
                } catch (ReglaDatosException $e) {
                    $res['descartadas'][] = ['afirmacion' => $a, 'regla' => 'INV-8', 'motivo' => $e->getMessage()];
                }
            }
            $res['aceptadas'] = $finales;
            $ins = $this->pdo->prepare('INSERT INTO descarte (fuente_id, regla, motivo, afirmacion_json) VALUES (?,?,?,?)');
            foreach ($res['descartadas'] as $d) {          // VR-8
                $ins->execute([$fuente['id'], $d['regla'], $d['motivo'], json_encode($d['afirmacion'], JSON_UNESCAPED_UNICODE)]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return $res;
    }

    private function esDemo(array $fuente): bool
    {
        return str_starts_with((string) ($fuente['identificador_demo'] ?? ''), 'DEMO-');
    }

    private function cargoId(string $titulo, array $fuente, bool $vacante): int
    {
        $org = $this->orgId();
        $s = $this->pdo->prepare('SELECT id FROM cargo WHERE organizacion_id = ? AND titulo_original = ?');
        $s->execute([$org, $titulo]);
        $id = $s->fetchColumn();
        if ($id) { return (int) $id; }
        $codigo = $this->esDemo($fuente)
            ? sprintf('DEMO-C-%03d', (int) $this->pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM cargo')->fetchColumn())
            : null;
        $this->pdo->prepare('INSERT INTO cargo (organizacion_id, identificador_demo, titulo_original, es_vacante) VALUES (?,?,?,?)')
            ->execute([$org, $codigo, $titulo, $vacante ? 1 : 0]);
        return (int) $this->pdo->lastInsertId();
    }

    private function personaId(string $nombre, array $fuente): int
    {
        $s = $this->pdo->prepare('SELECT id FROM persona WHERE nombre = ?');
        $s->execute([$nombre]);
        $id = $s->fetchColumn();
        if ($id) { return (int) $id; }
        if (!$this->esDemo($fuente) && ($fuente['tipo_fuente'] ?? '') !== 'oficial_cliente') {
            throw new ReglaDatosException('INV-8: no se registra una persona sin fuente oficial del cliente ni codigo DEMO-');
        }
        $codigo = $this->esDemo($fuente)
            ? sprintf('DEMO-P-%03d', (int) $this->pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM persona')->fetchColumn())
            : null;
        $this->pdo->prepare('INSERT INTO persona (identificador_demo, nombre, fuente_oficial_id) VALUES (?,?,?)')
            ->execute([$codigo, $nombre, $codigo === null ? $fuente['id'] : null]);
        return (int) $this->pdo->lastInsertId();
    }

    private function aplicar(array $a, array $fuente): void
    {
        switch ($a['sujeto_tipo']) {
            case 'organizacion':
                $sujetoId = $this->orgId();
                break;
            case 'cargo':
                $sujetoId = $this->cargoId($a['sujeto'], $fuente, $a['es_vacante']);
                $this->actualizarCargo($sujetoId, $a);
                break;
            default: // persona
                $sujetoId = $this->personaId($a['sujeto'], $fuente);
                if ($a['atributo'] === 'vinculo') {                       // vinculo: persona <-> cargo (nunca en vacantes: VR-5)
                    $cargo = $this->cargoId($a['valor'], $fuente, false);
                    $e = $this->pdo->prepare('SELECT 1 FROM vinculo WHERE persona_id = ? AND cargo_id = ?');
                    $e->execute([$sujetoId, $cargo]);
                    if (!$e->fetchColumn()) {
                        $this->pdo->prepare('INSERT INTO vinculo (persona_id, organizacion_id, cargo_id, sede) VALUES (?,?,?,?)')
                            ->execute([$sujetoId, $this->orgId(), $cargo, 'no_especificada']);
                    }
                }
        }

        // E-6: la version se calcula como el maximo existente + 1 para el mismo sujeto y atributo
        // (evita chocar con el indice unico uq_afirmacion_version del Dia 3).
        $v = $this->pdo->prepare('SELECT COALESCE(MAX(version),0)+1 FROM afirmacion WHERE sujeto_tipo = ? AND sujeto_id = ? AND atributo = ?');
        $v->execute([$a['sujeto_tipo'], $sujetoId, $a['atributo']]);
        $version = (int) $v->fetchColumn();

        $this->pdo->prepare(
            'INSERT INTO afirmacion (sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id,
                                     estado_evidencia, vigencia, idioma, traduccion_es, huella, version)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $a['sujeto_tipo'], $sujetoId, $a['atributo'], $a['valor'], $a['texto_literal'], $fuente['id'],
            $a['estado_evidencia'], $a['vigencia'], $a['idioma'], $a['traduccion_es'], $a['huella'], $version,
        ]);
    }

    /** INV-2: titulo original, idioma y traduccion en campos separados del cargo; familia y nivel. */
    private function actualizarCargo(int $cargoId, array $a): void
    {
        if ($a['atributo'] === 'titulo') {
            $this->pdo->prepare('UPDATE cargo SET idioma_titulo = ?, traduccion_titulo = ? WHERE id = ?')
                ->execute([$a['idioma'], $a['traduccion_es'], $cargoId]);
        } elseif ($a['atributo'] === 'familia') {
            $this->pdo->prepare('UPDATE cargo SET familia_funcional = ? WHERE id = ?')->execute([$a['valor'], $cargoId]);
        } elseif ($a['atributo'] === 'nivel') {
            $this->pdo->prepare('UPDATE cargo SET nivel = ? WHERE id = ?')->execute([$a['valor'], $cargoId]);
        }
    }
}