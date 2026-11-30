---
name: feature-reports
description: Context and contracts for the EvoFit reports module and report-filtering feature.
---

# EvoFit reports module

Use this guide when analyzing or changing report selection, filtering, authorization, or PDF output. The scope and behavior in this guide are confirmed for the first implementation.

## Current request flow

1. `app/Router.php` dispatches `/reportes` to `ControllerReports::index()` and `/reportes/generar` to `ControllerReports::generarPdf()`. The attendance, client, and payment reports also have legacy routes ending in `/fpdf`.
2. `app/controllers/ControllerReports.php` checks the session and report access, chooses one of six report handlers, loads rows from models, maps them to display values, and calls `outputTableReport()`.
3. `app/models/Asistencia.php` and `Pago.php` provide attendance and payment rows. `app/models/Reporte.php` provides client, user, plan, and trainer rows.
4. `app/libraries/fpdf/fpdf-output-pdf.php` is the local FPDF 1.9 implementation. The controller creates landscape A4 tables, emits an inline PDF, uses fixed column widths, repeats the table heading after page breaks, and truncates cell content to fit.
5. `app/views/reportes/index.php` renders one card per report. Administrators see all six reports; receptionists see plans and trainers only. The controller enforces that same report-level access.

Related application context: [`docs/flujo-app.md`](../../docs/flujo-app.md).

## Confirmed first-release scope

| Report key | Source | Useful selection criteria available or derivable from current queries |
|---|---|---|
| `asistencias` | `Asistencia::getAll()` | Inclusive attendance date range, customer, and recording staff |
| `clientes` | `Reporte::getClientesReporte()` | Active/inactive, membership state, plan, and assigned trainer |
| `pagos` | `Pago::getAll()` | Inclusive payment date range, payment state, customer, plan, and payment method |
| `usuarios` | `Reporte::getUsuariosReporte()` | Active/inactive and role |
| `planes` | `Reporte::getPlanesReporte()` | Active/inactive |
| `entrenadores` | `Reporte::getEntrenadoresReporte()` | Active/inactive and whether assigned customers exist |

All six existing report types are in scope. Each report must offer the criteria in its row and allow the user to select its output columns. No SQL schema or migrations were found in the repository; verify any additional field or relationship against the live database before relying on it.

## Request contract

Keep report type and the existing POST generation endpoint. The payload is:

```text
tipo_reporte: one of asistencias, clientes, pagos, usuarios, planes, entrenadores
filtros[...]: report-specific optional criteria
columnas[]: optional, report-specific display-field keys
```

Validation rules:

- Allowlist report types, filter names, filter values, and column keys per report.
- Accept `fecha_desde` and `fecha_hasta` independently as optional, valid `YYYY-MM-DD` dates. Empty dates retain the current global report behavior; when both are supplied, require `fecha_desde <= fecha_hasta`. Treat each supplied endpoint as inclusive.
- Validate identifiers as positive integers and status values against explicit enums. Ignore neither malformed input nor unknown fields silently; return a clear client error using the application's established response pattern.
- Build SQL values with PDO parameters. Dynamic column selection must use trusted allowlisted definitions, never request-provided SQL identifiers.
- Reuse the current role policy: administrators may request all reports; receptionists may request only plans and trainers. Enforce it server-side regardless of what the view displays.
- Preserve a useful default column selection and reject an empty/invalid explicit selection rather than generating an unusable PDF.

## PDF and view constraints

- The current view links directly to report generation; the requested experience changes each card action to open a report-specific filter modal.
- Keep forms usable with keyboard navigation, labels, validation feedback, and sensible defaults.
- Report columns currently have hard-coded widths sized for landscape A4. Any customizable column set must calculate or resolve safe widths within the printable area, preserve readable text, and handle pagination and empty results.
- Include the applied selection/filter summary in the PDF so the output is interpretable after download.
- Do not add a new export format unless separately requested.

## Implementation sequence

1. Confirm filter criteria, column selection, and default behavior with the product owner.
2. Define per-report allowlists and implement validated, parameterized model queries.
3. Add accessible filter modals to the report cards and submit the confirmed contract.
4. Adapt PDF headings, selected columns, widths, filter summary, empty state, and page breaks.
5. Verify role restrictions, filter boundaries, invalid input, no-result output, and representative PDF layouts; update `docs/flujo-app.md` if routes or flows change.

## Phase 1 — per-report filter and column contract

Phase 1 defines, per report, the exact filter keys, value domains, and selectable column keys. These are the allowlists the model and controller must enforce. Default columns are the columns emitted today, so an empty request preserves current output.

### Common rules

- `tipo_reporte` ∈ {asistencias, clientes, pagos, usuarios, planes, entrenadores}.
- Filters arrive as `filtros[...]`; omit a key to apply no filter for it.
- Columns arrive as `columnas[]`; omit it (or pass the full default set) to use defaults. An empty `columnas[]` array is rejected.
- `fecha_desde` / `fecha_hasta` are optional `YYYY-MM-DD`, each inclusive; when both are present require `fecha_desde <= fecha_hasta`.
- Identifiers are positive integers; enum values are validated against the listed domains.

### asistencias

- Filters:
  - `fecha_desde`, `fecha_hasta` → `a.fecha_asist`
  - `id_cliente` (positive int) → `a.id_cliente`
  - `id_usuario` (positive int, recording staff) → `a.id_usuario`
- Columns (key → label):
  - `cedula` → Cédula · `cliente` → Cliente · `fecha_entrada` → Fecha/Hora de entrada · `hora_salida` → Hora de salida · `registrado_por` → Registrado por
- Default columns: `cedula`, `cliente`, `fecha_entrada`, `hora_salida`.

### clientes

- Filters:
  - `estado` ∈ {activo, inactivo} → `c.activo` (1/0)
  - `membresia` ∈ {activo, vencido, sin_plan} → the `estatus_membresia` CASE
  - `id_plan` (positive int) → `p.id_plan` via inscripción
  - `id_coach` (positive int) → `c.id_coach`
- Columns: `cedula`, `cliente`, `telefono`, `correo`, `plan`, `membresia`, `entrenador`, `estado` (labels as today).
- Default columns: all eight.

### pagos

- Filters:
  - `fecha_desde`, `fecha_hasta` → `p.fecha_pago`
  - `estatus` ∈ {0, 1, 2} (anulado, pendiente, aprobado) → `p.estatus`
  - `id_cliente` (positive int) → `p.id_cliente`
  - `id_plan` (positive int) → `p.id_plan`
  - `id_metodo` (positive int) → `p.id_metodo`
- Columns: `numero`, `cedula`, `cliente`, `plan`, `monto`, `fecha`, `metodo`, `referencia`, `estado`, `cajero`.
- Default columns: all ten.

### usuarios

- Filters:
  - `estado` ∈ {activo, inactivo} → `u.activo`
  - `id_rol` ∈ {1, 2, 3} → `u.id_rol`
- Columns: `nombre_usuario`, `rol`, `estado`.
- Default columns: all three.

### planes

- Filters:
  - `estado` ∈ {activo, inactivo} → `plan.activo`
- Columns: `plan`, `precio`, `duracion`, `estado`.
- Default columns: all four.

### entrenadores

- Filters:
  - `estado` ∈ {activo, inactivo} → `u.activo`
  - `con_clientes` ∈ {todos, con, sin} → `total_clientes > 0` (con) or `= 0` (sin)
- Columns: `entrenador`, `cliente`, `cedula`, `total_clientes`, `estado`.
- Default columns: all five.
