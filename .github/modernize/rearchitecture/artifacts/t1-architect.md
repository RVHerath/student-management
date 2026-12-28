# t1 — Architecture Analysis

## Summary

Analyzed the existing Laravel 12 server-rendered application and confirmed a 16-unit architecture around authentication, academic scope, accounts, role permissions, and operational workflows. The architecture artifacts now provide implementation navigation and preserve existing route/middleware/data boundaries.

## Deliverables

- [architecture_index.md](./architecture_index.md) — implementation guide and per-unit navigation.
- [unit_graph.yaml](./unit_graph.yaml) — 16 externally triggerable units and dependencies.
- [migration_boundary.yaml](./migration_boundary.yaml) — phased implementation scope and preserved legacy residue.
- [wire_contracts.yaml](./wire_contracts.yaml) — existing auth, quiz, and private attachment contracts.
- [shared_modules.yaml](./shared_modules.yaml) — shared Laravel modules and field whitelists.
- [cross_unit_state.yaml](./cross_unit_state.yaml) — auth, scope, enrollment, and role/permission state flows.
- [seams.yaml](./seams.yaml) — protected-route envelope seam.
- [project-structure.md](./project-structure.md) — global layers and functional domains.
- [tech-stack.md](./tech-stack.md) — existing runtime and build facts.
- [data-model.md](./data-model.md) — existing entities and relationships.
- [units/](./units/) — behavior, bindings, and non-binding decomposition candidates for all 16 units.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/clarification.md` — clarified Laravel 12/Blade/Vite preservation, Bootstrap 5.3, accessibility, role, scope, and migration requirements.
- `.github/modernize/rearchitecture/board.md` — current phase and baseline task context.
- `.github/modernize/rearchitecture/learnings/architect/laravel-scope-and-role-boundaries.md` — prior scope and role decisions.

## Evidence Mapping

- Clarification: server-side routes and middleware → `migration_boundary.yaml::runtime_reachable` and `seams.yaml::routes/web.php:32`.
- Clarification: Super Admin alone manages roles/permissions → `unit_graph.yaml::role-permissions`, `cross_unit_state.yaml::role-permission-state`, and `RoleManagementController.php:59-68`.
- Clarification: teacher/course scope and student/enrollment scope → `unit_graph.yaml::course-offerings-enrollments` and `course-offering-scope`/`student-enrollment-scope` flows.
- Clarification: learning resources and private uploads → `wire_contracts.yaml::learning-resource-download` and `migration_boundary.yaml::AnnouncementController.php` scope.
- Clarification: additive reversible migrations → `migration_boundary.yaml::database/migrations/` must-rewrite scope and `data-model.md` preserved entity inventory.

## Verification

- Per-unit completeness: 16 units, 16 behavior files, 16 bindings files, 16 unit-decomposition files.
- `php artisan test`: 27 passed, 10 failed.
- `npm run build`: failed; Vite executable unavailable.
- Profile and role route names are absent from `php artisan route:list`.
- Existing worktree changes were inspected and not modified.

## Remaining Work

- DBA must add reversible resource and quiz persistence changes.
- UX/backend/frontend roles must implement the scoped resource and role flows.
- Teamlead must turn the architecture contracts into implementation tasks and test strategy.

