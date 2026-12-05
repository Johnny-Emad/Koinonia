<?php

namespace App\Http\Requests;

use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Support\AttendanceWeek;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $accessibleServiceIds = $user->isAdmin() ? null : $user->accessibleServiceIds();
        $hasServiceAccess = static function (int $serviceId) use ($user, $accessibleServiceIds): bool {
            if ($user->isAdmin()) {
                return true;
            }

            return $user->isActiveAccount()
                && $user->hasRole('Servant')
                && $accessibleServiceIds->contains($serviceId);
        };

        $serviceId = $this->input('service_id');
        $service = is_int($serviceId) || is_string($serviceId)
            ? Service::query()->find($serviceId)
            : null;
        if ($service && ! $hasServiceAccess($service->id)) {
            return false;
        }

        $gradeId = $this->input('grade_id');
        $grade = is_int($gradeId) || is_string($gradeId)
            ? Grade::query()->find($gradeId)
            : null;
        if ($grade && ! $hasServiceAccess($grade->service_id)) {
            return false;
        }

        $studentIds = collect($this->input('attendance', []))
            ->pluck('student_id')
            ->filter(static fn (mixed $studentId): bool => is_int($studentId)
                || (is_string($studentId) && ctype_digit($studentId)))
            ->filter()
            ->unique();

        $studentServiceIds = Student::query()
            ->whereIn('students.id', $studentIds)
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->pluck('grades.service_id')
            ->unique();

        foreach ($studentServiceIds as $serviceId) {
            if (! $hasServiceAccess((int) $serviceId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $gradeRule = Rule::exists('grades', 'id');
        $serviceId = $this->input('service_id');

        if (is_int($serviceId) || is_string($serviceId)) {
            $gradeRule->where('service_id', $serviceId);
        }

        return [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'grade_id' => ['required', 'integer', $gradeRule],
            'week_start' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.student_id' => ['required', 'integer', 'distinct', 'exists:students,id'],
            'attendance.*.status' => ['required', Rule::in(['present', 'absent'])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $weekStart = CarbonImmutable::parse($this->input('week_start'));

                if ($weekStart->dayOfWeekIso !== 6) {
                    $validator->errors()->add('week_start', 'يجب اختيار يوم السبت كبداية لأسبوع الحضور.');
                }

                $user = $this->user();

                if (! $user->isAdmin()) {
                    if (today()->dayOfWeekIso !== 5) {
                        $validator->errors()->add('week_start', 'يمكن للخدام تسجيل الحضور يوم الجمعة فقط.');
                    }

                    if (! $weekStart->isSameDay(AttendanceWeek::currentStart())) {
                        $validator->errors()->add('week_start', 'يمكن للخدام تسجيل الحضور للأسبوع الحالي فقط.');
                    }
                }

                $studentIds = collect($this->input('attendance'))
                    ->pluck('student_id')
                    ->map(fn (int|string $studentId): int => (int) $studentId);

                $eligibleStudentIds = Student::query()
                    ->whereIn('id', $studentIds)
                    ->where('grade_id', (int) $this->input('grade_id'))
                    ->pluck('id')
                    ->map(fn (int $studentId): int => $studentId);

                if ($studentIds->diff($eligibleStudentIds)->isNotEmpty()) {
                    $validator->errors()->add(
                        'attendance',
                        'يجب أن يكون جميع المخدومين المختارين غير محذوفين ومنتمين إلى الصف المحدد.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'week_start.before_or_equal' => 'لا يمكن تسجيل الحضور لأسبوع مستقبلي.',
            'week_start.date_format' => 'يجب إدخال تاريخ صحيح لبداية أسبوع الحضور.',
            'attendance.*.student_id.distinct' => 'لا يمكن إضافة المخدوم أكثر من مرة في السجل نفسه.',
            'attendance.*.status.in' => 'يجب أن تكون حالة الحضور حاضرًا أو غائبًا.',
        ];
    }
}
