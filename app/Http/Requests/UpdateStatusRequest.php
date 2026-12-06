<?php

namespace App\Http\Requests;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manageStatus', $this->route('report'));

        return true;
    }

    public function rules(): array
    {
        $maxCount = config('jalankita.photo.max_count');
        $maxKb = config('jalankita.photo.max_kb');

        return [
            'current_status' => ['required', Rule::enum(ReportStatus::class)],
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000', 'required_if:status,'.ReportStatus::Ditolak->value],
            'photos' => ['nullable', 'array', "max:{$maxCount}"],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png', "max:{$maxKb}"],
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }
}