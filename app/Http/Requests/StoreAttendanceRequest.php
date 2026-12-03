<?php

namespace App\Http\Requests;

use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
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

        $serviceId = $this->input('service_id');
        $service = is_int($serviceId) || is_string($serviceId)
            ? Service::query()->find($serviceId)
            : null;
        if ($service && ! $user->hasServiceAccess($service->id)) {
            return false;
        }

        $gradeId = $this->input('grade_id');
        $grade = is_int($gradeId) || is_string($gradeId)
            ? Grade::query()->find($gradeId)
            : null;
        if ($grade && ! $user->hasServiceAccess($grade->service_id)) {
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
            if (! $user->hasServiceAccess((int) $serviceId)) {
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
            'attendance_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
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

                $studentIds = collect($this->input('attendance'))
                    ->pluck('student_id')
                    ->map(fn (int|string $studentId): int => (int) $studentId);

                $eligibleStudentIds = Student::query()
                    ->whereIn('id', $studentIds)
                    ->where('grade_id', (int) $this->input('grade_id'))
                    ->where('status', 'active')
                    ->pluck('id')
                    ->map(fn (int $studentId): int => $studentId);

                if ($studentIds->diff($eligibleStudentIds)->isNotEmpty()) {
                    $validator->errors()->add(
                        'attendance',
                        'يجب أن يكون جميع الطلاب المختارين نشطين ومنتمين إلى الصف المحدد.'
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
            'attendance_date.before_or_equal' => 'لا يمكن تسجيل الحضور بتاريخ مستقبلي.',
            'attendance.*.student_id.distinct' => 'لا يمكن إضافة الطالب أكثر من مرة في السجل نفسه.',
            'attendance.*.status.in' => 'يجب أن تكون حالة الحضور حاضرًا أو غائبًا.',
        ];
    }
}
