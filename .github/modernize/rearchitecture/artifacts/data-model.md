# Data Model

## Entity inventory
- `users` — staff/student login accounts, status, password-change flag, department link.
- `roles` / `permissions` / pivot tables — role and permission assignment.
- `students` — user-linked student profile and legacy/name/address fields.
- `faculties` / `departments` / `degree_programs` — academic hierarchy.
- `courses` / `degree_program_course` — catalog and program relationship.
- `course_offerings` — course, program, lecturer, academic year, semester, status.
- `enrollments` — student-to-offering enrollment and status.
- `attendance_sessions` / `attendance_records` — offering attendance and student marks.
- `quizzes` / `quiz_questions` / `quiz_attempts` / `quiz_responses` — quiz publication, responses, scoring.
- `examinations` / `exam_results` — examination publication and student grades.
- `timetable_entries` — scheduled offering rooms/time.
- `fee_invoices` / `fee_payments` — finance and PayHere/transfer state.
- `announcements` / `announcement_reads` — notification audience and read state.

## Key relationships
- User has one Student profile.
- User belongs to many active/inactive Roles; Role belongs to many Permissions.
- Department belongs to Faculty and has Degree Programs and staff.
- Degree Program belongs to Department and belongs to many Courses.
- Course Offering belongs to Course, Degree Program, and optional lecturer User.
- Enrollment belongs to Student and Course Offering.
- Quiz belongs to Course Offering and User creator; Questions, Attempts, and Responses are child records.
- Attendance Session belongs to Course Offering/User creator and has Records.
- Examination belongs to Course Offering/User creator and has Exam Results.

## Key entities
- `User` — authentication identity plus role/permission assignments.
- `Student` — student academic profile and enrollment anchor.
- `CourseOffering` — primary teacher/student scope boundary.
- `Enrollment` — authoritative student authorization for course content.
- `Quiz` — published course assessment with attempts.
- `Announcement` — existing notification surface with attachment support.
- `Role` / `Permission` — Super Admin-controlled authorization graph.

## Transactions
- Quiz creation and attempt submission use database transactions in `QuizController`.
- Quiz grading uses a database transaction.
- Role permission synchronization uses a database transaction in `RoleManagementController`.
- Student and staff account workflows use database transactions/DB writes in their controllers and seeders.
