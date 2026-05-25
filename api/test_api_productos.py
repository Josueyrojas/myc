#!/usr/bin/env python3
"""
SGIVPOS - Sprint 07
Script Python: GET API Productos
Columnas reales: codigo_barras, precio_compra, precio_venta, stock_actual, stock_minimo
"""

import urllib.request
import urllib.parse
import urllib.error
import json

BASE_URL = "http://localhost:8081/api/productos.php"

C = {
    "verde":    "\033[92m",
    "azul":     "\033[94m",
    "amarillo": "\033[93m",
    "rojo":     "\033[91m",
    "cyan":     "\033[96m",
    "reset":    "\033[0m",
    "bold":     "\033[1m",
}

def c(txt, col): return f"{C.get(col,'')}{txt}{C['reset']}"
def sep(titulo=""):
    print(f"\n{c('─'*62, 'azul')}")
    if titulo: print(f"{c('  '+titulo, 'bold')}\n")

def get(params=None):
    url = BASE_URL + ("?" + urllib.parse.urlencode(params) if params else "")
    sep(f"GET  {url}")
    try:
        with urllib.request.urlopen(
            urllib.request.Request(url, headers={"Content-Type": "application/json"}),
            timeout=10
        ) as r:
            data = json.loads(r.read())

        print(f"  Estado : {c('HTTP 200 OK ✔', 'verde')}")

        if "total" in data:
            print(f"  Total en BD : {c(str(data['total']), 'amarillo')}  |  "
                  f"Devueltos: {c(str(data['count']), 'amarillo')}")

        print(f"\n{c('  JSON completo:', 'bold')}")
        print(json.dumps(data, ensure_ascii=False, indent=2))

        # Tabla resumen si es lista
        if isinstance(data.get("data"), list):
            sep("Tabla resumen")
            print(f"  {'ID':<5} {'Código':<16} {'Nombre':<32} "
                  f"{'P.Venta':>9} {'Stock':>6} {'Alerta':>7}")
            print("  " + "-"*74)
            for p in data["data"]:
                alerta = c("  ⚠ BAJO", "rojo") if p.get("alerta_stock") else ""
                print(f"  {str(p.get('id_producto','')):<5} "
                      f"{str(p.get('codigo_barras','N/A'))[:14]:<16} "
                      f"{str(p.get('nombre',''))[:30]:<32} "
                      f"${float(p.get('precio_venta',0)):>8,.2f} "
                      f"{str(p.get('stock_actual',0)):>6}"
                      f"{alerta}")

        elif isinstance(data.get("data"), dict):
            p = data["data"]
            sep(f"Producto: {p.get('nombre','')}")
            campos = ['id_producto','codigo_barras','precio_compra',
                      'precio_venta','stock_actual','stock_minimo',
                      'categoria','proveedor','margen_pct','alerta_stock']
            for k in campos:
                if k in p:
                    val = c(str(p[k]), 'amarillo') if k in ('precio_venta','margen_pct') else str(p[k])
                    print(f"  {k:<22} {val}")

        return data

    except urllib.error.URLError as e:
        print(c(f"  ✖ Error de conexión: {e.reason}", "rojo"))
        print(c("  ¿Está corriendo Docker?  docker-compose up -d", "amarillo"))
        return None


if __name__ == "__main__":
    print(c("\n╔══════════════════════════════════════════════════╗", "azul"))
    print(c("║  SGIVPOS - Sprint 07  │  Python  │  GET         ║", "azul"))
    print(c("║  API 1: Productos     │  MyC El Puente          ║", "azul"))
    print(c("╚══════════════════════════════════════════════════╝", "azul"))

    print(c("\n► Test 1: Listar todos los productos", "bold"))
    get()

    print(c("\n► Test 2: Obtener producto id=1", "bold"))
    get({"id": 1})

    print(c("\n► Test 3: Buscar mangueras con stock bajo", "bold"))
    get({"buscar": "manguera", "stock_bajo": 1, "limit": 5})

    sep()
    print(c("  ✔ Script finalizado\n", "verde"))
