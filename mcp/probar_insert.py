"""E5 (segunda parte): con el usuario del servidor MCP un INSERT debe FALLAR por permisos (error 1142)."""
import pymysql
from servidor import conectar

con = conectar()
try:
    with con.cursor() as cur:
        cur.execute("INSERT INTO organizacion (razon_social) VALUES ('prueba que debe fallar')")
except pymysql.err.OperationalError as e:
    if e.args[0] != 1142:
        raise
    print("OK, INSERT rechazado (error 1142)")
else:
    con.rollback()
    print("PROBLEMA: el INSERT fue aceptado; se revirtio sin confirmar")
finally:
    con.close()
