# Laravel Scope and Role Boundaries

Preserve the existing Laravel route/middleware envelope and use course-offering/enrollment relationships as the reusable authorization scope for resources and quizzes.

## What Happened
The architecture analysis found that role/permission and profile work exists in the worktree but is not declared in `routes/web.php`. The existing quiz controller already has a course-offering/lecturer and student-enrollment scope pattern that future learning resources should reuse. The project preserves Laravel 12, Blade, and Bootstrap 5.3 assets.

## Takeaway
- Do not replace authentication or route middleware; integrate new protected routes into the existing `auth + active + password.changed + prevent.back` group.
- Super Admin is the sole role permitted to mutate roles and permissions; protect the Super Admin target role.
- Teacher resource and quiz authorization should start from `course_offerings.lecturer_user_id`.
- Student resource and quiz authorization should require `enrollments.status = enrolled` for the same course offering.
- Upload files to private storage and serve them only through an authorized Blade route/controller.

## History
- 2026-12-28 (student-management/t1): initial architecture boundary and scope decision
- 2026-12-28 (student-management/t1): verified the worktree profile and role-permission controllers are present but neither route family is registered; resource and quiz implementations must wire routes without replacing the protected middleware envelope.
