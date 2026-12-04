<?php

namespace App\Modules\ProjectProgress\Http\Requests;

use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreProgressRequest extends FormRequest
{
    private const TITLE_MAX = 150;

    private const PERCENT_MIN = 0;

    private const PERCENT_MAX = 100;

    public function authorize(): bool
    {
        $booking = Booking::query()->findOrFail($this->route('booking'));
        Gate::authorize('post', [ProjectProgress::class, $booking]);

        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.self::TITLE_MAX],
            'description' => ['required', 'string', 'max:'.config('teman_arsitek.booking.text_max_length')],
            'percent' => ['required', 'integer', 'between:'.self::PERCENT_MIN.','.self::PERCENT_MAX],
            'attachments' => ['nullable', 'array', 'max:'.config('teman_arsitek.project_progress.max_attachments')],
            'attachments.*' => [
                'file',
                'mimes:'.config('teman_arsitek.project_progress.attachment_mimes'),
                'max:'.config('teman_arsitek.uploads.max_image_kb'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = intdiv((int) config('teman_arsitek.uploads.max_image_kb'), 1024);

        return [
            'title.required' => 'Judul pembaruan wajib diisi.',
            'title.max' => 'Judul pembaruan maksimal :max karakter.',
            'description.required' => 'Jelaskan pekerjaan yang sudah dilakukan.',
            'description.max' => 'Deskripsi maksimal :max karakter.',
            'percent.required' => 'Progres 0–100%.',
            'percent.integer' => 'Progres 0–100%.',
            'percent.between' => 'Progres 0–100%.',
            'attachments.max' => 'Maksimal :max lampiran.',
            'attachments.*.mimes' => 'Format lampiran harus JPG atau PNG.',
            'attachments.*.file' => 'Format lampiran harus JPG atau PNG.',
            'attachments.*.max' => "Ukuran lampiran maksimal {$maxMb} MB.",
            'attachments.*.uploaded' => "Lampiran gagal diunggah. Pastikan ukurannya maksimal {$maxMb} MB.",
        ];
    }

    /**
     * @return array{title: string, description: string, percent: int}
     */
    public function progressData(): array
    {
        return [
            'title' => (string) $this->validated('title'),
            'description' => (string) $this->validated('description'),
            'percent' => (int) $this->validated('percent'),
        ];
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    public function attachmentFiles(): array
    {
        return array_values($this->file('attachments') ?? []);
    }
}
