#!/usr/bin/env python3
"""
SGIVPOS - Sprint 07
Script Python: POST API Categorías
Columnas reales: id_categoria, nombre, descripcion, activo
"""

import urllib.request
import urllib.error
import json
import time

BASE_URL = "http://localhost:8081/api/categorias.php"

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
    print(f"\n{c('─'*62, 'cyan')}")
    if titulo: print(f"{c('  '+titulo, 'bold')}\n")

def get_categorias():
    try:
        with urllib.request.urlopen(
            urllib.request.Request(BASE_URL, headers={"Content-Type": "application/json"}),
            timeout=10
        ) as r:
            return json.loads(r.read()).get("data", [])
    except Exception:
        return []

def post_categoria(payload: dict):
    data = json.dumps(payload).encode("utf-8")
    sep(f"POST  {BASE_URL}")
    print(f"  {c('Body enviado:', 'amarillo')}")
    print(json.dumps(payload, ensure_ascii=False, indent=4))

    req = urllib.request.Request(
        BASE_URL, data=data, method="POST",
        headers={"Content-Type": "application/json; charset=utf-8"}
    )
    try:
        with urllib.request.urlopen(req, timeout=10) as r:
            status    = r.status
            respuesta = json.loads(r.read())
        print(f"\n  Estado : {c(f'HTTP {status} Created ✔', 'verde')}")
        print(f"\n{c('  JSON respuesta:', 'bold')}")
        print(json.dumps(respuesta, ensure_ascii=False, indent=2))
        return respuesta

    except urllib.error.HTTPError as e:
        err = json.loads(e.read().decode("utf-8"))
        print(f"\n  Estado : {c(f'HTTP {e.code}', 'rojo')}")
        print(f"  {c('Error:', 'rojo')} {json.dumps(err, ensure_ascii=False, indent=2)}")
        return None
    except urllib.error.URLError as e:
        print(c(f"  ✖ Conexión fallida: {e.reason}", "rojo"))
        print(c("  ¿Docker corriendo?  docker-compose up -d", "amarillo"))
        return None


if __name__ == "__main__":
    print(c("\n╔══════════════════════════════════════════════════╗", "cyan"))
    print(c("║  SGIVPOS - Sprint 07  │  Python  │  POST        ║", "cyan"))
    print(c("║  API 2: Categorías    │  MyC El Puente          ║", "cyan"))
    print(c("╚══════════════════════════════════════════════════╝", "cyan"))

    # Estado inicial
    sep("Estado inicial")
    antes = get_categorias()
    print(f"  Categorías actuales: {c(str(len(antes)), 'amarillo')}")
    for cat in antes:
        print(f"  [{cat['id_categoria']}] {cat['nombre']}"
              f"  (productos: {cat.get('total_productos',0)})")

    # Test 1: Crear categoría válida
    ts = int(time.time()) % 10000
    print(c(f"\n► Test 1: Crear categoría nueva", "bold"))
    r1 = post_categoria({
        "nombre":      f"Abrazaderas  {ts}",
        "descripcion": "Abrazaderas para sistemas de aire comprimido"
    })
    nueva_id = r1.get("id_categoria") if r1 else None

    # Test 2: Duplicado (409)
    print(c(f"\n► Test 2: Duplicado — espera HTTP 409", "bold"))
    post_categoria({
        "nombre":      f"Accesorios Neumáticos {ts}",
        "descripcion": "Intento de duplicado"
    })

    # Test 3: Sin nombre (400)
    print(c(f"\n► Test 3: Sin campo nombre — espera HTTP 400", "bold"))
    post_categoria({"descripcion": "No tiene nombre"})

    # Estado final
    sep("Estado final")
    despues = get_categorias()
    print(f"  Categorías ahora: {c(str(len(despues)), 'amarillo')}  (antes: {len(antes)})")
    for cat in despues:
        marca = c("  ← NUEVA", "verde") if cat.get("id_categoria") == nueva_id else ""
        print(f"  [{cat['id_categoria']}] {cat['nombre']}{marca}")

    sep()
    print(c("  ✔ Script POST finalizado\n", "verde"))
