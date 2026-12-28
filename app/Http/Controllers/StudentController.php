<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\DegreeProgram;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\User;
use App\Notifications\StudentAccountApproved;
use App\Services\AccountEmailVerificationSender;
use App\Services\PasswordSetupLinkSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class StudentController extends Controller
{
    public function __construct(
        private PasswordSetupLinkSender $passwordSetupLinkSender,
        private AccountEmailVerificationSender $verificationSender
    ) {}

    public function create()
    {
        $this->ensureAdministratorAccess();

        $degreePrograms = DegreeProgram::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('register-student', compact('degreePrograms'));
    }

    public function store(Request $request)
    {
        $this->ensureAdministratorAccess();

        $validated = $request->validate([
            'reg_no' => ['required', 'string', 'max:255', 'unique:students,reg_no'],
            'degree_program_id' => [
                'required',
                'integer',
                Rule::exists('degree_programs', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'Address' => ['required', 'string', 'max:255'],
            'dob' => ['required', 'date', 'before:today'],
            'Age' => ['nullable', 'integer', 'min:1', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => ['required', 'in:male,female,other'],
        ]);

        DB::transaction(function () use ($validated) {
            $studentRole = Role::where('slug', 'student')->firstOrFail();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Str::random(64),
            ]);

            // Newly registered student accounts must be activated by an administrator.
            $user->status = 'pending';
            $user->must_change_password = true;
            $user->save();

            $student = new Student([
                'reg_no' => $validated['reg_no'],
                'degree_program_id' => $validated['degree_program_id'],
                'Address' => $validated['Address'],
                'dob' => $validated['dob'],
                'Age' => $validated['Age'] ?? null,
                'phone' => $validated['phone'],
                'gender' => $validated['gender'],
                'status' => 'active',
            ]);

            // Retain legacy columns until existing student data has been migrated.
            $student->name = $validated['name'];
            $student->email = $validated['email'];

            $user->student()->save($student);
            $user->roles()->syncWithoutDetaching([$studentRole->id]);
            StudentActivity::create([
                'student_id' => $student->id,
                'actor_id' => auth()->id(),
                'event_type' => 'registered',
            ]);
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student registered successfully!');
    }

    public function pendingAccounts()
    {
        $this->ensureAdministratorAccess();

        $students = Student::with(['user', 'degreeProgram'])
            ->whereHas('user', fn ($query) => $query->whereIn('status', ['pending', 'active']))
            ->latest()
            ->paginate(15);

        return view('student-accounts.pending', compact('students'));
    }

    public function activateAccount(Request $request, Student $student)
    {
        $this->ensureAdministratorAccess();
        $student->loadMissing('user');

        abort_if(! $student->user, 409, 'This student does not have a linked user account.');
        $validated = $request->validate([
            'reg_no' => [
                Rule::requiredIf(blank($student->reg_no)),
                'nullable',
                'string',
                'max:255',
                Rule::unique('students', 'reg_no')->ignore($student->id),
            ],
        ]);
        $regNo = $validated['reg_no'] ?? $student->reg_no;
        abort_if(blank($regNo), 422, 'Assign a student ID before approving this account.');
        abort_unless(
            in_array($student->user->status, ['pending', 'active'], true),
            409,
            'This account cannot be activated.'
        );

        $wasPending = $student->user->status === 'pending';
        DB::transaction(function () use ($student, $wasPending, $regNo) {
            if ($student->reg_no !== $regNo) {
                $student->update(['reg_no' => $regNo]);
            }
            $student->user->forceFill(['status' => 'active'])->save();

            if ($wasPending) {
                StudentActivity::create([
                    'student_id' => $student->id,
                    'actor_id' => auth()->id(),
                    'event_type' => 'account_approved',
                ]);
            }
        });

        if ($wasPending && ! $this->sendApprovalEmail($student->user)) {
            return redirect()->route('student-accounts.pending')
                ->with('warning', 'Student account approved, but the email could not be delivered. Check the mail settings and use Resend email to retry.');
        }

        return redirect()->route('student-accounts.pending')
            ->with('success', 'Student account approved and email sent.');
    }

    public function resendApprovalEmail(Student $student)
    {
        $this->ensureAdministratorAccess();
        $student->loadMissing('user');

        abort_if(! $student->user, 409, 'This student does not have a linked user account.');
        abort_unless($student->user->status === 'active', 409, 'Only active student accounts can receive an approval email.');

        if (! $this->sendApprovalEmail($student->user)) {
            return redirect()->route('student-accounts.pending')
                ->with('warning', 'The email could not be delivered. Check the mail settings and try again.');
        }

        return redirect()->route('student-accounts.pending')
            ->with('success', 'Email sent to the student.');
    }

    public function edit($id)
    {
        $this->ensureAdministratorAccess();

        $student = Student::with(['user', 'degreeProgram'])->findOrFail($id);

        if (! $student->user) {
            abort(409, 'This student does not have a linked user account.');
        }

        if (in_array($student->status, ['withdrawn', 'graduated'], true)) {
            abort(409, 'Withdrawn or graduated students cannot be edited.');
        }

        $degreePrograms = DegreeProgram::where('status', 'active')
            ->when($student->degree_program_id, fn ($query) => $query->orWhere('id', $student->degree_program_id))
            ->orderBy('name')
            ->get();

        return view('edit-student', compact('student', 'degreePrograms'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureAdministratorAccess();

        $student = Student::with('user')->findOrFail($id);

        if (! $student->user) {
            abort(409, 'This student does not have a linked user account.');
        }

        if (in_array($student->status, ['withdrawn', 'graduated'], true)) {
            abort(409, 'Withdrawn or graduated students cannot be edited.');
        }

        $validated = $request->validate([
            'reg_no' => ['required', 'string', 'max:255', 'unique:students,reg_no,'.$student->id],
            'degree_program_id' => [
                'nullable',
                'integer',
                Rule::exists('degree_programs', 'id')->where(
                    fn ($query) => $query->where('status', 'active')
                        ->orWhere('id', $student->degree_program_id)
                ),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$student->user_id],
            'Address' => ['required', 'string', 'max:255'],
            'dob' => ['required', 'date', 'before:today'],
            'Age' => ['nullable', 'integer', 'min:1', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => ['required', 'in:male,female,other'],
        ]);

        DB::transaction(function () use ($student, $validated) {
            $user = $student->user;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->save();

            $student->reg_no = $validated['reg_no'];
            if (array_key_exists('degree_program_id', $validated)) {
                $student->degree_program_id = $validated['degree_program_id'];
            }
            $student->Address = $validated['Address'];
            $student->dob = $validated['dob'];
            $student->Age = $validated['Age'] ?? null;
            $student->phone = $validated['phone'];
            $student->gender = $validated['gender'];

            // Keep legacy fields synchronized during the transition period.
            $student->name = $validated['name'];
            $student->email = $validated['email'];
            $student->save();
            StudentActivity::create([
                'student_id' => $student->id,
                'actor_id' => auth()->id(),
                'event_type' => 'updated',
            ]);
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student updated successfully!');
    }

    public function withdraw($id)
    {
        $this->ensureAdministratorAccess();

        $student = Student::with('user')->findOrFail($id);

        if (! $student->user) {
            abort(409, 'This student does not have a linked user account.');
        }

        if ($student->status === 'withdrawn') {
            return redirect()->route('dashboard')
                ->with('success', 'Student is already withdrawn.');
        }

        if ($student->status === 'graduated') {
            abort(409, 'Graduated student records are read-only and cannot be withdrawn.');
        }

        DB::transaction(function () use ($student) {
            $student->status = 'withdrawn';
            $student->save();

            $student->user->status = 'inactive';
            $student->user->save();
            StudentActivity::create([
                'student_id' => $student->id,
                'actor_id' => auth()->id(),
                'event_type' => 'withdrawn',
            ]);
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student withdrawn successfully!');
    }

    private function ensureAdministratorAccess(): void
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['super-admin', 'admin']),
            403,
            'Student-wide management is limited to administrators until staff access scopes are configured.'
        );
    }

    private function sendApprovalEmail(User $user): bool
    {
        if (config('mail.default') === 'log') {
            return false;
        }

        $needsPasswordSetup = $user->must_change_password;

        if (! $user->hasVerifiedEmail()) {
            return $this->verificationSender->send($user, $needsPasswordSetup ? 'setup' : 'continue');
        }

        if ($needsPasswordSetup) {
            return $this->passwordSetupLinkSender->send($user);
        }

        try {
            $user->notify(new StudentAccountApproved);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
