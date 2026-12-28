## [t1.1] Restored profile and role routes
- The route declarations were missing despite controllers/views/tests existing in the worktree.
- Profile updates now enforce `profile.update` directly and retain permission middleware on the route.
- Role management remains controller-gated by active `super-admin` role and rejects edits to the Super Admin role.
- Added `profile_photo_path` to the User fillable list to make the existing profile photo flow persist correctly.
- Focused tests pass: 5 passed, 0 failed.
- Full suite: 32 passed, 5 failed; failures remain in existing AcademicModulesTest and AnnouncementAttachmentTest work.
- Vite build blocked: vite executable unavailable and package-lock.json absent.
- Learnings consumed: [architect/laravel-scope-and-role-boundaries]
