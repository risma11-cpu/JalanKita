<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($report = $this->route('report')) {
            Gate::authorize('update', $report);
        }

        return true;
    }

    public function rules(): array
    {
        $report = $this->route('report');
        $maxCount = config('jalankita.photo.max_count');
        $maxKb = config('jalankita.photo.max_kb');

        return [
            // Kategori nonaktif hanya boleh dipertahankan pada laporan lama.
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where(
                fn ($query) => $query->where(fn ($q) => $q->where('is_active', true)
                    ->when($report, fn ($q) => $q->orWhere('id', $report->category_id)))
            )],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'location_name' => ['required', 'string', 'max:150'],
            'village' => ['required', 'string', 'max:100'],
            'district' => ['required', Rule::in(config('jalankita.districts'))],
            'latitude' => ['required', 'numeric', 'between:'.config('jalankita.bounds.south').','.config('jalankita.bounds.north')],
            'longitude' => ['required', 'numeric', 'between:'.config('jalankita.bounds.west').','.config('jalankita.bounds.east')],
            'photos' => [$report ? 'nullable' : 'required', 'array', "max:{$maxCount}"],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png', "max:{$maxKb}"],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
            'statement' => ['accepted'],
        ];
    }

    /** Kolom yang boleh disimpan ke tabel reports. */
    public function reportData(): array
    {
        return $this->safe()->only([
            'category_id', 'title', 'description', 'location_name',
            'village', 'district', 'latitude', 'longitude',
        ]);
    }

    public function messages(): array
    {
        return [
            'latitude.between' => 'Titik lokasi harus berada di dalam wilayah Kabupaten Pidie.',
            'longitude.between' => 'Titik lokasi harus berada di dalam wilayah Kabupaten Pidie.',
        ];
    }
}