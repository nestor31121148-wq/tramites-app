# Simulación con datos ficticios

> DATOS FICTICIOS PARA SIMULACIÓN. No son personas ni documentos reales.

Generada: 2026-11-27T11:25:17

- Casos simulados: **6**
- Requisitos validados por interoperabilidad: **5**
- Requisitos aportados con PDF ficticio: **7**
- Requisitos pendientes: **2**

| Folio | Ciudadano ficticio | Trámite | Validados | Aportados | Pendientes | Soporte PDF |
|---|---|---|---:|---:|---|---|
| SIM-20261127-001 | Ana Pérez (FICTICIA) | Emisión o Renovación de Pasaporte | 1 | 1 | Ninguno | soporte_pasaporte_demo.pdf |
| SIM-20261127-002 | Carlos Mendoza (FICTICIO) | Constancia de Residencia y Vivienda | 1 | 2 | Ninguno | contrato_arrendamiento_demo.pdf |
| SIM-20261127-003 | María Rojas (FICTICIA) | Emisión de Cédula de Identidad (DEMO) | 1 | 1 | Ninguno | partida_nacimiento_demo.pdf |
| SIM-20261127-004 | José González (FICTICIO) | Permiso de Circulación (DEMO) | 1 | 2 | Ninguno | autorizacion_vehiculo_demo.pdf |
| SIM-20261127-005 | Lucía Fernández (FICTICIA) | Constancia de Residencia y Vivienda | 1 | 1 | Ninguno | soporte_residencia_demo.pdf |
| SIM-20261127-006 | Andrés López (FICTICIO) | Registro de Nacimiento (DEMO) | 0 | 0 | Documento de identidad del solicitante (ficticio), Certificado médico de nacimiento (ficticio) | No adjuntado |

## Registro detallado

El detalle completo (respuestas, requisitos aplicables, origen de cada
validación y el texto exacto del QR) está en `data/simulacion.json`.

Los ciudadanos consultables están en `data/interop.json` y los trámites
DEMO en `data/store.json` (visibles en el portal y el backoffice).

Además, `data/reportes.json` contiene un reporte de ejemplo **DEMO** (datos ficticios)
para probar en el backoffice la recepción de un problema con su trámite en curso y las
acciones de validar o rechazar.
