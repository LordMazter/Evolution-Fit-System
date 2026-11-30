---
name: app-services-logic
description: Connection skill for EvoFit domain models, services, database schema and business logic. Load it before reading or changing data access, queries, or business rules.
---

# EvoFit services and business logic (connection)

Use this guide before touching data access, business rules, or queries. It maps models, services, and the MySQL schema (`db_evofit`).

## Data access

- `app/database/Database.php` holds a single shared PDO connection (host `localhost`, db `db_evofit`, `utf8mb4`).
- `app/models/Model.php` is the abstract base; models expose static methods and extend `Model`.
- Prefer prepared statements with named parameters. Dynamic values must never be interpolated as SQL identifiers; build identifiers only from trusted allowlists.

## Models and responsibilities

| Model | Key responsibilities |
|---|---|
| `Usuario` | Role constants (1 admin, 2 recepcionista, 3 entrenador), `getRoleName`, auth lookup (`findById`), staff CRUD. |
| `Cliente` | Active client list (`getAll`), `findByCedula`, create/update, soft-delete (`activo=0`). |
| `Asistencia` | `getToday` (today's entries), `getAll` (full history), `checkActivoHoy`, `registrarEntrada`, `registrarSalida`, membership check via `Inscripcion`. |
| `Pago` | `getAll` (payment history joined with client/plan/method/user), `create`, `cambiarEstatus`, `getDataForApproval`. |
| `Plan` | `getAll` (active), `nameExists`, create/update/soft-delete. |
| `MetodoPago` | `getAll` payment methods. |
| `Inscripcion` | `actualizarOcrear` (create/renew plan), `obtenerVigente` (valid membership). |
| `Entrenador` | Trainers, availability, requests, assignments, routines, sessions, and attendance marks. |
| `Reporte` | Read-only report queries: clients, users, plans, trainers. |
| `PagoService` | `cambiarEstatus` — transactional payment approval that also activates/renews the client's inscription. |

## Key business rules

- Payment approval (`PagoService::cambiarEstatus`) locks the payment, updates status, and calls `Inscripcion::actualizarOcrear` inside a transaction.
- Membership validity: an `inscripcion` is valid when `CURDATE() BETWEEN fecha_inicio AND fecha_fin`.
- Client access (attendance): requires an existing client, no active entry today, and a valid membership.
- Soft deletes use `cliente.activo`, `plan.activo`, `usuario.activo`, and `rutina_entrenamiento.activa`.

## Schema notes (MySQL `db_evofit`)

Tables: `rol`, `usuario`, `cliente`, `entrenador`, `asistencia`, `inscripcion`, `plan`, `pago`, `metodo_pago`, `solicitud_entrenador`, `solicitud_entrenador_horario`, `disponibilidad_entrenador`, `rutina_entrenamiento`, `sesion_entrenamiento`.

Relevant enumerations:

- `pago.estatus`: 0=anulado, 1=pendiente, 2=aprobado.
- `sesion_entrenamiento.estado`: pendiente, entrenamiento, sin_entrenamiento, cancelado.
- `solicitud_entrenador.estado`: pendiente, asignada, cancelada.
- `cliente.activo`, `plan.activo`, `usuario.activo`: 1=active, 0=inactive.

A schema dump with sample data exists locally at `.temp/backup/db_evofit_2026-11-29.sql` (the `.temp/` directory is gitignored).

Related: `docs/flujo-app.md`, `.skills/app-flow-mapping/SKILL.md`, `.skills/feature-reports/SKILL.md`.
