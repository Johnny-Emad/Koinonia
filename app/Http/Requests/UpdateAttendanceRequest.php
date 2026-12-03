<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use App\Support\AttendanceWeek;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');

        return $attendance instanceof Attendance
            && $this->user()?->hasServiceAccess($attendance->student->grade->service_id) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['present', 'absent'])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->user()->isAdmin()) {
                    return;
                }

                if (today()->dayOfWeekIso !== 5) {
                    $validator->errors()->add('status', 'يمكن للخدام تعديل الحضور يوم الجمعة فقط.');
                }

                $attendance = $this->route('attendance');

                if ($attendance instanceof Attendance
                    && ! $attendance->week_start->isSameDay(AttendanceWeek::currentStart())) {
                    $validator->errors()->add('status', 'يمكن للخدام تعديل حضور الأسبوع الحالي فقط.');
                }
            },
        ];
    }
}
