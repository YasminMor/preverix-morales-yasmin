"""Servidor MCP de SOLO LECTURA de PREVERIX (Dia 4).

Herramientas:
  - buscar_cargos(familia, nivel, solo_sin_titular)
  - ver_afirmaciones(codigo)
Se conecta con el usuario preverix_lectura, que solo tiene permiso SELECT. No hay herramientas de escritura.
Requisitos:  pip install "mcp[cli]" pymysql
"""
import json
import os
from pathlib import Path

import pymysql
from mcp.server.fastmcp import FastMCP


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
        user=os.environ["MCP_DB_USER"],          # nunca root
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
    """Busca cargos. familia y nivel filtran por texto; solo_sin_titular deja solo los cargos sin persona vinculada.
    Devuelve titulo original, traduccion y estado de evidencia del titulo."""
    sql = """
        SELECT c.identificador_demo AS codigo, c.titulo_original, c.idioma_titulo, c.traduccion_titulo,
               c.familia_funcional, c.nivel, c.es_vacante,
               (SELECT a.estado_evidencia FROM afirmacion a
                 WHERE a.sujeto_tipo='cargo' AND a.sujeto_id=c.id AND a.atributo='titulo'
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
    """Devuelve las afirmaciones de un cargo o de una persona (codigo DEMO-C-nnn o DEMO-P-nnn),
    con estado, vigencia, fuente y fechas."""
    destino = consultar("SELECT 'cargo' AS tipo, id FROM cargo WHERE identificador_demo=%s "
                        "UNION SELECT 'persona', id FROM persona WHERE identificador_demo=%s", (codigo, codigo))
    if not destino:
        return a_json({"codigo": codigo, "error": "No existe un cargo ni una persona con ese codigo"})
    d = destino[0]
    filas = consultar(
        """SELECT a.atributo, a.valor, a.texto_literal, a.idioma, a.traduccion_es,
                  a.estado_evidencia, a.vigencia, a.version, a.es_historico,
                  f.identificador_demo AS fuente, f.titulo AS fuente_titulo, f.enlace_o_documento,
                  f.fecha_dato, f.fecha_consulta
             FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo=%s AND a.sujeto_id=%s ORDER BY a.id""",
        (d["tipo"], d["id"]),
    )
    return a_json({"codigo": codigo, "tipo": d["tipo"], "afirmaciones": filas})


if __name__ == "__main__":
    mcp.run()  # stdio, para Visual Studio Code
