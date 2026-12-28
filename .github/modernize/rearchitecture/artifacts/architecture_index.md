# Architecture Index

## Implementation Guide

This index is not the full contract. Do not implement from this file alone; follow the artifact paths below.

### Global artifacts
- `unit_graph.yaml` — unit boundaries, routes, dependencies, dynamic entrypoints, and shared refs.
- `migration_boundary.yaml` — implementation scope. Read `must_rewrite`; do not treat `source_anchors` as rewrite targets.
- `wire_contracts.yaml` — existing HTTP/file contracts. Filter by `unit == <unit_name>` or `unit == global`.
- `shared_modules.yaml` — shared code/data fields. Filter rows whose `used_by_units` contains the assigned unit.
- `cross_unit_state.yaml` — implicit auth/session/database flows. Filter by `writer.unit` or `reader.unit`.
- `project-structure.md`, `tech-stack.md`, `data-model.md` — existing global context.

### Unit: auth-session
- external trigger: login, logout, password reset/change routes.
- must read: `units/auth-session/behavior.yaml`, `units/auth-session/bindings.yaml`, `units/auth-session/unit_decomposition.yaml`.
- relevant global rows: `wire_contracts.yaml` login/authenticate/protected-route; `shared_modules.yaml` routes-web/user-model; `cross_unit_state.yaml` authenticated-user/password-change.
- completion evidence: preserve redirects, throttle, active-account check, password-changed gate, and session invalidation.

### Unit: profile
- external trigger: worktree profile edit/update routes; not yet wired in `routes/web.php`.
- must read: `units/profile/behavior.yaml`, `units/profile/bindings.yaml`, `units/profile/unit_decomposition.yaml`.
- relevant global rows: shared user-model; protected-route contract.
- completion evidence: named routes exist, validation passes, image storage and removal are safe, no secrets exposed.

### Unit: student-accounts
- external trigger: student self-registration and staff approval/withdraw routes.
- must read: `units/student-accounts/behavior.yaml`, `units/student-accounts/bindings.yaml`, `units/student-accounts/unit_decomposition.yaml`.
- relevant global rows: student-model/user-model; auth cross-unit states.
- completion evidence: approval and self-registration behavior remains, account status/password rules remain intact.

### Unit: staff-accounts
- external trigger: staff account create/resend/status routes.
- relevant artifacts: `units/staff-accounts/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: user-model/routes-web.
- completion evidence: lecturers/HOD scope and password setup delivery remain functional.

### Unit: role-permissions
- external trigger: role/permission worktree controller; routes absent.
- relevant artifacts: `units/role-permissions/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: role-model/user-model; role-permission cross-unit state.
- completion evidence: only active super-admin can view or mutate, super-admin target protected, transaction sync preserved.

### Unit: academic-catalog
- external trigger: course/faculty/department/degree-program routes.
- relevant artifacts: `units/academic-catalog/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: academic-scope/shared models.
- completion evidence: add/update and permission branches preserve active-status validation.

### Unit: course-offerings-enrollments
- external trigger: course-offering and enrollment routes.
- relevant artifacts: `units/course-offerings-enrollments/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: course-offering-model/enrollment-model/academic-scope; scope flows.
- completion evidence: assigned lecturer scope and enrolled status remain authoritative.

### Unit: attendance
- external trigger: attendance session routes.
- relevant artifacts: `units/attendance/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: course-offering-model.
- completion evidence: only enrolled students can be marked.

### Unit: quizzes
- external trigger: quiz listing/create/publish/attempt/grade/result routes.
- relevant artifacts: `units/quizzes/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: quiz-model/course-offering/enrollment scope flows and quiz wire contract.
- completion evidence: teacher scope, student enrollment scope, attempt limits, time limits, MCQ/true-false validation preserved.

### Unit: examinations
- external trigger: examination and result publication routes.
- relevant artifacts: `units/examinations/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: course-offering model and scope flow.
- completion evidence: only enrolled students receive marks and unpublished results remain hidden.

### Unit: timetable
- external trigger: timetable routes.
- relevant artifacts: `units/timetable/{behavior,bindings,unit_decomposition}.yaml`.
- completion evidence: room/time overlap validation remains.

### Unit: fees
- external trigger: invoice/payment and PayHere callback routes.
- relevant artifacts: `units/fees/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: user/student scope and PayHere contract.
- completion evidence: callback signature validation and student invoice scope remain.

### Unit: announcements
- external trigger: notification listing/store/read/attachment routes.
- relevant artifacts: `units/announcements/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: announcement-model and learning-resource download contract.
- completion evidence: private storage, MIME/size validation, audience scope, and authorized download remain.

### Unit: reports
- external trigger: report display/export routes.
- relevant artifacts: `units/reports/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: enrollment-model and report contract.
- completion evidence: export contains only scoped active enrollments.

### Unit: dashboards
- external trigger: admin/student/staff dashboard routes.
- relevant artifacts: `units/dashboards/{behavior,bindings,unit_decomposition}.yaml`.
- relevant global rows: academic-scope/student-model/auth flow.
- completion evidence: role-specific dashboard and cache headers remain.

### Unit: public-pages
- external trigger: about/contact routes.
- relevant artifacts: `units/public-pages/{behavior,bindings,unit_decomposition}.yaml`.
- completion evidence: existing public URLs and views remain.

## Smoke Verification
- `php artisan test`: 27 passed, 10 failed, 263 assertions.
- `npm run build`: failed; `vite` is not available because dependencies are not installed (no `node_modules/.bin/vite`).
- Node: v24.22.2; npm: 11.19.1; PHP: 8.2.12.
- `php artisan route:list --name=roles` and `--name=profile`: no matching routes; the worktree controllers remain unwired.
