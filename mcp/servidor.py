"""Servidor MCP de SOLO LECTURA de PREVERIX (Dia 5).

Herramientas:
- buscar_cargos(familia, nivel, solo_sin_titular)
- ver_afirmaciones(codigo)
- ver_vacios(expediente_id)
- ver_expediente(expediente_id)
Se conecta con el usuario preverix_lectura (solo SELECT).
"""
import json
import os
from pathlib import Path

import pymysql
from mcp.server.fastmcp import FastMCP

FRASE_CIERRE = "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"


def cargar_env() -> None:
    ruta = Path(__file__).resolve().parent.parent / ".env"
    if ruta.is_file():
        for linea in ruta.read_text(encoding="utf-8").splitlines():
            linea = linea.strip()
            if linea and not linea.startswith("#") and "=" in linea:
                k, v = linea.split("=", 1)
                os.environ.setdefault(k.strip(), v.strip())


cargar_env()
mcp = FastMCP("preverix-lectura")


def conectar():
    return pymysql.connect(
        host=os.environ.get("DB_HOST", "127.0.0.1"),
        user=os.environ["MCP_DB_USER"],
        password=os.environ.get("MCP_DB_PASS", ""),
        database=os.environ.get("DB_NAME", "preverix"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
    )


def consultar(sql: str, params: tuple = ()) -> list:
    con = conectar()
    try:
        with con.cursor() as cur:
            cur.execute(sql, params)
            return list(cur.fetchall())
    finally:
        con.close()


def a_json(datos) -> str:
    return json.dumps(datos, ensure_ascii=False, default=str, indent=2)


@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> str:
    """Busca cargos por familia, nivel y titularidad. Devuelve codigo, titulo original, traduccion, pertinencia y estado."""
    sql = """
        SELECT c.identificador_demo AS codigo, c.titulo_original, c.idioma_titulo, c.traduccion_titulo,
               c.familia_funcional, c.nivel, c.pertinencia,
               (SELECT a.estado_evidencia FROM afirmacion a
                 WHERE a.sujeto_tipo='cargo' AND a.sujeto_id=c.id AND a.atributo='titulo' AND a.es_historico=0
                 ORDER BY a.id DESC LIMIT 1) AS estado,
               NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id=c.id) AS sin_titular
          FROM cargo c
         WHERE 1=1
    """
    params: list = []
    if familia:
        sql += " AND (c.familia_funcional LIKE %s OR c.titulo_original LIKE %s)"
        params += [f"%{familia}%", f"%{familia}%"]
    if nivel:
        sql += " AND c.nivel LIKE %s"
        params.append(f"%{nivel}%")
    if solo_sin_titular:
        sql += " AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id=c.id)"
    sql += " ORDER BY c.id"
    filas = consultar(sql, tuple(params))
    return a_json({"total": len(filas), "cargos": filas})


@mcp.tool()
def ver_afirmaciones(codigo: str) -> str:
    """Devuelve las afirmaciones de un cargo, persona u organizacion (codigo DEMO-C-nnn, DEMO-P-nnn o 'ORG'),
    con id, estado, vigencia, fuente y fechas."""
    if codigo.upper() == "ORG":
        destino = [{"tipo": "organizacion", "id": 1}]
    else:
        destino = consultar(
            "SELECT 'cargo' AS tipo, id FROM cargo WHERE identificador_demo=%s "
            "UNION SELECT 'persona', id FROM persona WHERE identificador_demo=%s",
            (codigo, codigo),
        )
    if not destino:
        return a_json({"codigo": codigo, "error": "No existe un cargo ni una persona con ese codigo"})
    d = destino[0]
    filas = consultar(
        """SELECT CONCAT('AF-', a.id) AS codigo_afirmacion, a.atributo, a.valor, a.texto_literal,
                  a.estado_evidencia, a.vigencia, a.version, a.es_historico,
                  f.identificador_demo AS fuente, f.titulo AS fuente_titulo, f.enlace_o_documento,
                  f.fecha_dato, f.fecha_consulta
             FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo=%s AND a.sujeto_id=%s AND a.es_historico=0 ORDER BY a.id""",
        (d["tipo"], d["id"]),
    )
    return a_json({"codigo": codigo, "tipo": d["tipo"], "afirmaciones": filas})


@mcp.tool()
def ver_vacios(expediente_id: int = 1) -> str:
    """Ejecuta la auditoria de las 9 celdas de la matriz y devuelve celdas, estado, motivo y tarea correctiva."""
    celdas = consultar(
        """SELECT id, familia_funcional, nivel, aplicabilidad, prioridad
             FROM celda_matriz
            WHERE expediente_id=%s
            ORDER BY FIELD(familia_funcional, 'Compras de bienes', 'Materiales y almacenes', 'Usuario técnico'),
                     FIELD(nivel, 'Gerencia', 'Jefatura / Superintendencia', 'Profesional')""",
        (expediente_id,),
    )
    vacios = []
    for c in celdas:
        nombre = f"{c['familia_funcional']} × {c['nivel']}"
        if c["aplicabilidad"].strip().lower() != "aplica":
            continue
        afs = consultar(
            """SELECT a.estado_evidencia, a.vigencia
                 FROM afirmacion a
                 JOIN cargo cg ON a.sujeto_tipo='cargo' AND a.sujeto_id=cg.id
                WHERE cg.celda_matriz_id=%s AND a.es_historico=0
                  AND a.estado_evidencia <> 'sin_hallazgos'
                  AND a.vigencia <> 'desactualizada'""",
            (c["id"],),
        )
        if not afs:
            vacios.append({
                "celda": nombre,
                "estado": "Sin evidencia",
                "motivo": "Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.",
                "tarea_correctiva": f"Buscar en el portal de proveedores y organigrama oficial el área de {c['familia_funcional']} (nivel {c['nivel']}).",
            })
            continue

        tiene_cliente = any(
            a["estado_evidencia"] in ("confirmado_cliente", "corroborado") and a["vigencia"] == "vigente_con_evidencia"
            for a in afs
        )
        if tiene_cliente:
            continue

        solo_sug = all(a["estado_evidencia"] in ("sugerido", "en_conflicto") for a in afs)
        if solo_sug:
            vacios.append({
                "celda": nombre,
                "estado": "Solo sugerida",
                "motivo": "Todas las afirmaciones registradas están en estado sugerido o en conflicto.",
                "tarea_correctiva": f"Verificar mediante canal oficial los cargos sugeridos en {c['familia_funcional']} (nivel {c['nivel']}).",
            })
        else:
            vacios.append({
                "celda": nombre,
                "estado": "Evidencia parcial",
                "motivo": "Existen afirmaciones públicas o de fuente única, pero ninguna confirmada por el cliente.",
                "tarea_correctiva": f"Solicitar confirmación directa al cliente sobre el área de {c['familia_funcional']} (nivel {c['nivel']}).",
            })

    cierre = FRASE_CIERRE if not vacios else f"Se detectaron {len(vacios)} vacíos."
    return a_json({"expediente_id": expediente_id, "total_vacios": len(vacios), "mensaje_cierre": cierre, "vacios": vacios})


@mcp.tool()
def ver_expediente(expediente_id: int = 1) -> str:
    """Devuelve la ficha del caso: organizacion, oferta, ruta, objetivo, canales oficiales (afirmaciones de la org) y acciones R01."""
    exp = consultar(
        """SELECT e.*, o.razon_social, o.nombre_comercial, o.dominio_oficial
             FROM expediente e
             JOIN organizacion o ON o.id = e.organizacion_id
            WHERE e.id=%s""",
        (expediente_id,),
    )
    if not exp:
        return a_json({"error": "Expediente no encontrado"})

    af_org = consultar(
        """SELECT CONCAT('AF-', a.id) AS codigo_afirmacion, a.atributo, a.valor, a.estado_evidencia, a.vigencia,
                  f.identificador_demo AS fuente, f.enlace_o_documento
             FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo='organizacion' AND a.sujeto_id=%s AND a.es_historico=0""",
        (exp[0]["organizacion_id"],),
    )

    acciones = consultar(
        """SELECT ac.id, ac.paso, ac.responsable, ac.fecha, ac.canal, ac.estado,
                  cg.identificador_demo AS cargo_codigo, cg.titulo_original
             FROM accion ac
             LEFT JOIN cargo cg ON cg.id = ac.cargo_id
            WHERE ac.expediente_id=%s ORDER BY ac.id""",
        (expediente_id,),
    )
    return a_json({
        "expediente": exp[0],
        "afirmaciones_organizacion": af_org,
        "acciones_r01": acciones,
    })


if __name__ == "__main__":
    mcp.run()