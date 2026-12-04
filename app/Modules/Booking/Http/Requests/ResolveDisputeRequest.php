<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\DisputeOutcome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Keputusan admin atas sengketa: hasil dan catatan wajib.
 */
class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', Rule::enum(DisputeOutcome::class)],
            'resolution' => ['required', 'string', 'max:'.config('teman_arsitek.booking.reason_max_length')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outcome.required' => 'Pilih keputusan sengketa.',
            'outcome.enum' => 'Pilih keputusan sengketa.',
            'resolution.required' => 'Catatan keputusan wajib diisi.',
            'resolution.max' => 'Catatan keputusan maksimal :max karakter.',
        ];
    }

    public function outcome(): DisputeOutcome
    {
        return DisputeOutcome::from((string) $this->validated('outcome'));
    }

    public function resolution(): string
    {
        return (string) $this->validated('resolution');
    }
}
