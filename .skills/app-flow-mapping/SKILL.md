---
name: app-flow-mapping
description: Connection skill mapping the EvoFit application flow, routing, sessions/roles and request lifecycle. Load it before any task that crosses module boundaries or touches routing, controllers, views, or navigation.
---

# EvoFit application flow (connection)

Use this guide to orient any change that crosses module boundaries: routing, sessions, roles, the request lifecycle, or locating a view/controller/model.

## Stack and entry point

- Plain PHP MVC, no framework. PSR-4 autoload maps `Evofit\` to `app/` (see `composer.json`).
- `index.php` bootstraps Composer, then calls `Evofit\Router::setSession()` and `Evofit\Router::run()`.
- `.htaccess` rewrites non-file/non-directory URLs to `index.php?path=...` under `/evofit/`.

## Request lifecycle

1. `.htaccess` turns the friendly URL into `index.php?path=<ruta>`.
2. `app/Router.php::setSession()` starts the PHP session.
3. `Router::run()` reads `$_GET['path']`, enforces global auth/role rules, and dispatches through a `switch`.
4. A controller function in `app/controllers/*` checks access and HTTP method, calls models, and renders a view or returns JSON/PDF/redirect.

## Routing map (paths under `/evofit/`)

| Area | Paths | Controller file |
|---|---|---|
| Auth | `/home`, `/login`, `/login/verify`, `/login/access`, `/logout` | `ControllerAuth.php` |
| Attendance | `/asistencia`, `/process-asistencia`, `/asistencia/salida` | `ControllerAttend.php` |
| Clients | `/clientes`, `/clientes/crear`, `/clientes/editar`, `/clientes/eliminar`, `/clientes/verificar-cedula` | `ControllerClients.php` |
| Payments | `/pagos`, `/pagos/registrar`, `/pagos/estatus` | `ControllerPayments.php` |
| Plans | `/planes`, `/planes/nuevo`, `/planes/verificar-nombre`, `/planes/editar`, `/planes/eliminar` | `ControllerPlans.php` |
| Users | `/usuarios`, `/usuarios/crear`, `/usuarios/verificar-cedula`, `/usuarios/editar`, `/usuarios/eliminar` | `ControllerUser.php` |
| Trainers | `/entrenadores`, `/entrenadores/bandeja`, `/entrenadores/clientes`, plus request/availability/routine/session/mark actions | `ControllerTrainers.php` |
| Reports | `/reportes`, `/reportes/generar`, `/reportes/{asistencias,clientes,pagos}/fpdf` | `ControllerReports.php` |

## Sessions, roles and authorization

- Session keys: `user_id`, `user` (cédula), `name`, `role_id`, `rol`.
- `Usuario::getRoleName($id_rol)` maps 1=administrador, 2=recepcionista, 3=entrenador.
- `Router::run()` re-validates `role_id` vs `rol` on authenticated requests and restricts `entrenador` to trainer routes.
- Each controller repeats module-level `checkAuth`/`checkAccess` guards.
- Reports: administrator sees all six; receptionist sees only plans and trainers (enforced in `ControllerReports::checkAccess`).

## Views and layouts

- Views under `app/views/<modulo>/index.php` include `layouts/header.php`, `layouts/navbar.php`, and `layouts/footer.php`.
- `header.php` loads Bootstrap; `footer.php` loads the Bootstrap bundle and, conditionally, DataTables.
- Client-side validations live in `public/js/validations/`.

## Conventions to preserve

- Controllers are namespaced functions (`Evofit\Controllers\<Area>`), required explicitly by `Router.php`.
- Models are static methods under `Evofit\Models`.
- Form actions use the flash-message + redirect pattern; lookups return JSON; reports emit an inline PDF.

Related: `docs/flujo-app.md`, `.skills/app-services-logic/SKILL.md`, `.skills/feature-reports/SKILL.md`.
