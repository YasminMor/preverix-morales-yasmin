"""E5 (segunda parte): con el usuario del servidor MCP un INSERT debe FALLAR por permisos (error 1142)."""
import pymysql
from servidor import conectar

con = conectar()
try:
    with con.cursor() as cur:
        cur.execute("INSERT INTO organizacion (razon_social) VALUES ('prueba que debe fallar')")
    con.commit()
    print("PROBLEMA: el INSERT funciono; el usuario tiene permisos de escritura")
except pymysql.err.OperationalError as e:
    print("OK, INSERT rechazado:", e)
finally:
    con.close()
