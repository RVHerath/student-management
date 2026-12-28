# Super Admin Route Gates

Super Admin role-management routes must use role-level authorization rather than ordinary permission middleware because an Admin must never gain role/permission management access.

## What Happened
The profile and role controllers existed in the worktree, but neither route family was declared. `t1.1` added the routes inside the existing protected middleware group and retained the controller-level Super Admin role check.

## Takeaway
- Keep profile routes in the existing protected envelope and add profile view/update permission middleware.
- Do not expose role-management routes through ordinary role permissions; controller authorization must require the active `super-admin` role.
- Continue rejecting the `super-admin` target role to prevent changing the immutable full-access role.
- Include `profile_photo_path` in `User::$fillable` before using it in profile mass assignment.

## History
- 2026-12-28 (student-management/t1.1): initial route remediation and Super Admin gate
