#!/usr/bin/env python3
"""Simulación con DATOS FICTICIOS del portal de trámites.

Genera o actualiza:
  - data/store.json       -> trámites DEMO visibles en portal/backoffice
  - data/interop.json     -> ciudadanos ficticios (si no existe)
  - data/simulacion.json  -> registro completo de cada caso simulado
  - docs/simulacion.md    -> informe legible

Uso: python scripts/simular.py
"""
from __future__ import annotations

import json
from datetime import datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DATA = ROOT / "data"
DOCS = ROOT / "docs"
STORE = DATA / "store.json"
INTEROP = DATA / "interop.json"
SIMULACION = DATA / "simulacion.json"
INFORME = DOCS / "simulacion.md"

AVISO = "DATOS FICTICIOS PARA SIMULACIÓN. No son personas ni documentos reales."

DEMO_TRAMITES = [
    {
        "id": "cedula-identidad-demo",
        "titulo": "Emisión de Cédula de Identidad (DEMO)",
        "institucion": "Servicio Nacional de Identificación (SIMULADO)",
        "categoria": "Identidad",
        "version": "v1.0",
        "ficha": {
            "tiempo_respuesta": "5 días hábiles (simulado)",
            "costo": "Gratuito (simulado)",
            "vigencia": "10 años (simulado)",
            "canal": "En línea / Taquilla municipal (simulado)",
            "oficinas": "Oficina ficticia Central",
        },
        "preguntas": [
            {
                "id": "tipo",
                "texto": "¿Primera emisión o renovación? (DEMO)",
                "opciones": ["primera", "renovacion"],
            }
        ],
        "requisitos": [
            {
                "id": "req-ced-id-demo",
                "nombre": "Documento de identidad anterior (ficticio)",
                "interop_key": "identidad",
                "condicion": {},
            },
            {
                "id": "req-ced-partida-demo",
                "nombre": "Acta de nacimiento certificada (ficticia)",
                "interop_key": None,
                "condicion": {"tipo": "primera"},
            },
        ],
    },
    {
        "id": "permiso-circulacion-demo",
        "titulo": "Permiso de Circulación (DEMO)",
        "institucion": "Dirección de Tránsito Municipal (SIMULADA)",
        "categoria": "General",
        "version": "v1.0",
        "ficha": {
            "tiempo_respuesta": "2 días hábiles (simulado)",
            "costo": "20 USD (simulado)",
            "vigencia": "12 meses (simulado)",
            "canal": "En línea (simulado)",
            "oficinas": "Oficina ficticia de Tránsito",
        },
        "preguntas": [
            {
                "id": "vehiculo",
                "texto": "¿El vehículo es propio o de un tercero? (DEMO)",
                "opciones": ["propio", "tercero"],
            }
        ],
        "requisitos": [
            {
                "id": "req-perm-id-demo",
                "nombre": "Documento de identidad (ficticio)",
                "interop_key": "identidad",
                "condicion": {},
            },
            {
                "id": "req-perm-res-demo",
                "nombre": "Constancia de residencia (ficticia)",
                "interop_key": "residencia",
                "condicion": {},
            },
            {
                "id": "req-perm-auto-demo",
                "nombre": "Autorización del propietario (ficticia)",
                "interop_key": None,
                "condicion": {"vehiculo": "tercero"},
            },
        ],
    },
    {
        "id": "registro-nacimiento-demo",
        "titulo": "Registro de Nacimiento (DEMO)",
        "institucion": "Registro Civil Municipal (SIMULADO)",
        "categoria": "Identidad",
        "version": "v1.0",
        "ficha": {
            "tiempo_respuesta": "7 días hábiles (simulado)",
            "costo": "Gratuito (simulado)",
            "vigencia": "Permanente (simulado)",
            "canal": "Taquilla municipal (simulada)",
            "oficinas": "Registro Civil ficticio",
        },
        "preguntas": [],
        "requisitos": [
            {
                "id": "req-nac-id-demo",
                "nombre": "Documento de identidad del solicitante (ficticio)",
                "interop_key": "identidad",
                "condicion": {},
            },
            {
                "id": "req-nac-cert-demo",
                "nombre": "Certificado médico de nacimiento (ficticio)",
                "interop_key": None,
                "condicion": {},
            },
        ],
    },
]

CIUDADANOS_FICTICIOS = {
    "V-12345678": "Ana Pérez (FICTICIA)",
    "V-87654321": "Carlos Mendoza (FICTICIO)",
    "V-11223344": "María Rojas (FICTICIA)",
    "V-55667788": "José González (FICTICIO)",
    "V-99887766": "Lucía Fernández (FICTICIA)",
    "V-44556677": "Andrés López (FICTICIO)",
}

CASOS = [
    {
        "doc_id": "V-12345678",
        "tramite_id": "pasaporte-ordinario",
        "respuestas": {"modalidad": "renovacion", "edad": "mayor", "apoderado": "no"},
        "archivo": "soporte_pasaporte_demo.pdf",
    },
    {
        "doc_id": "V-87654321",
        "tramite_id": "constancia-residencia",
        "respuestas": {"tenencia": "arrendatario"},
        "archivo": "contrato_arrendamiento_demo.pdf",
    },
    {
        "doc_id": "V-11223344",
        "tramite_id": "cedula-identidad-demo",
        "respuestas": {"tipo": "primera"},
        "archivo": "partida_nacimiento_demo.pdf",
    },
    {
        "doc_id": "V-55667788",
        "tramite_id": "permiso-circulacion-demo",
        "respuestas": {"vehiculo": "tercero"},
        "archivo": "autorizacion_vehiculo_demo.pdf",
    },
    {
        "doc_id": "V-99887766",
        "tramite_id": "constancia-residencia",
        "respuestas": {"tenencia": "familiar"},
        "archivo": "soporte_residencia_demo.pdf",
    },
    {
        "doc_id": "V-44556677",
        "tramite_id": "registro-nacimiento-demo",
        "respuestas": {},
        "archivo": None,
    },
]


def leer_json(ruta: Path, por_defecto):
    if ruta.exists():
        with ruta.open("r", encoding="utf-8") as fh:
            return json.load(fh)
    return por_defecto


def escribir_json(ruta: Path, datos) -> None:
    ruta.parent.mkdir(parents=True, exist_ok=True)
    with ruta.open("w", encoding="utf-8") as fh:
        json.dump(datos, fh, ensure_ascii=False, indent=2)
        fh.write("\n")


def cumple_condicion(condicion, respuestas: dict) -> bool:
    if not isinstance(condicion, dict):
        return True
    return all(respuestas.get(clave) == valor for clave, valor in condicion.items())


def main() -> None:
    generate_time = datetime.now()
    store = leer_json(STORE, {"tramites": []})
    interop = leer_json(INTEROP, {})
    tramites = store.setdefault("tramites", [])

    # Registrar trámites DEMO una sola vez.
    existentes = {t.get("id") for t in tramites}
    agregados = []
    for demo in DEMO_TRAMITES:
        if demo["id"] not in existentes:
            tramites.append(demo)
            agregados.append(demo["id"])
    if agregados:
        escribir_json(STORE, store)

    # Registrar ciudadanos ficticios si interop.json no existía.
    if not INTEROP.exists():
        registro = {"_aviso": AVISO}
        for doc_id, nombre in CIUDADANOS_FICTICIOS.items():
            registro[doc_id] = {
                "ciudadano": nombre,
                "verificados": {},
            }
        escribir_json(INTEROP, registro)
        interop = registro

    por_id = {t["id"]: t for t in tramites}
    casos = []
    total_validados = total_aportados = total_pendientes = 0

    for indice, caso in enumerate(CASOS, start=1):
        tramite = por_id[caso["tramite_id"]]
        respuestas = caso["respuestas"]
        verificados = interop.get(caso["doc_id"], {}).get("verificados", {})
        aplicables = [
            r for r in tramite.get("requisitos", [])
            if cumple_condicion(r.get("condicion", {}), respuestas)
        ]

        detalle = []
        validados = aportados = 0
        pendientes = []
        for req in aplicables:
            clave = req.get("interop_key")
            if clave and clave in verificados:
                estado = "Validado por interoperabilidad (simulado)"
                origen = "Estado"
                validados += 1
            elif caso["archivo"]:
                estado = "Aportado con PDF ficticio"
                origen = "Ciudadano"
                aportados += 1
            else:
                estado = "Pendiente"
                origen = "Ciudadano"
                pendientes.append(req["nombre"])
            detalle.append(
                {
                    "nombre": req["nombre"],
                    "origen": origen,
                    "estado": estado,
                }
            )

        folio = f"SIM-{generate_time:%Y%m%d}-{indice:03d}"
        qr = " | ".join(
            [
                f"Folio: {folio}",
                f"Trámite: {tramite['titulo']} ({tramite['version']})",
                f"ID Ciudadano: {caso['doc_id']}",
                f"Requisitos listos/validados: {validados + aportados} de {len(aplicables)}",
                f"Pendientes por aportar: {', '.join(pendientes) if pendientes else 'Ninguno'}",
                f"Soporte adjunto: {caso['archivo'] or 'No adjuntado'}",
            ]
        )

        casos.append(
            {
                "folio": folio,
                "timestamp": generate_time.isoformat(timespec="seconds"),
                "doc_id": caso["doc_id"],
                "ciudadano": interop.get(caso["doc_id"], {}).get(
                    "ciudadano", CIUDADANOS_FICTICIOS.get(caso["doc_id"], "FICTICIO")
                ),
                "tramite": {
                    "id": tramite["id"],
                    "titulo": tramite["titulo"],
                    "version": tramite["version"],
                },
                "respuestas": respuestas,
                "requisitos_aplicables": detalle,
                "validados_estado": validados,
                "aportados_ciudadano": aportados,
                "pendientes": pendientes,
                "archivo_soporte": caso["archivo"],
                "qr_payload": qr,
            }
        )
        total_validados += validados
        total_aportados += aportados
        total_pendientes += len(pendientes)

    registro = {
        "aviso": AVISO,
        "generada": generate_time.isoformat(timespec="seconds"),
        "tramites_demo_registrados": agregados or "(ya existían)",
        "ciudadanos_ficticios": CIUDADANOS_FICTICIOS,
        "casos": casos,
        "resumen": {
            "casos_simulados": len(casos),
            "requisitos_validados_estado": total_validados,
            "requisitos_aportados_ciudadano": total_aportados,
            "requisitos_pendientes": total_pendientes,
        },
    }
    escribir_json(SIMULACION, registro)

    lineas = [
        "# Simulación con datos ficticios",
        "",
        f"> {AVISO}",
        "",
        f"Generada: {registro['generada']}",
        "",
        f"- Casos simulados: **{len(casos)}**",
        f"- Requisitos validados por interoperabilidad: **{total_validados}**",
        f"- Requisitos aportados con PDF ficticio: **{total_aportados}**",
        f"- Requisitos pendientes: **{total_pendientes}**",
        "",
        "| Folio | Ciudadano ficticio | Trámite | Validados | Aportados | Pendientes | Soporte PDF |",
        "|---|---|---|---:|---:|---|---|",
    ]
    for caso in casos:
        lineas.append(
            "| {folio} | {ciudadano} | {titulo} | {val} | {ap} | {pen} | {archivo} |".format(
                folio=caso["folio"],
                ciudadano=caso["ciudadano"],
                titulo=caso["tramite"]["titulo"],
                val=caso["validados_estado"],
                ap=caso["aportados_ciudadano"],
                pen=", ".join(caso["pendientes"]) or "Ninguno",
                archivo=caso["archivo_soporte"] or "No adjuntado",
            )
        )
    lineas += [
        "",
        "## Registro detallado",
        "",
        "El detalle completo (respuestas, requisitos aplicables, origen de cada",
        "validación y el texto exacto del QR) está en `data/simulacion.json`.",
        "",
        "Los ciudadanos consultables están en `data/interop.json` y los trámites",
        "DEMO en `data/store.json` (visibles en el portal y el backoffice).",
        "",
    ]
    DOCS.mkdir(parents=True, exist_ok=True)
    INFORME.write_text("\n".join(lineas), encoding="utf-8")

    print(f"OK: {len(casos)} casos registrados")
    print(f"  -> {SIMULACION.relative_to(ROOT)}")
    print(f"  -> {INFORME.relative_to(ROOT)}")
    print(f"  -> trámites demo agregados: {len(agregados) if agregados != ['(ya existían)'] else 0}")


if __name__ == "__main__":
    main()
