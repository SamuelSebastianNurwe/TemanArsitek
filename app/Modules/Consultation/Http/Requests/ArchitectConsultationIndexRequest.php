<?php

namespace App\Modules\Consultation\Http\Requests;

use App\Modules\Consultation\Enums\ArchitectInboxFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArchitectConsultationIndexRequest extends FormRequest
{
    protected $redirectRoute = 'consultation.architect.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(ArchitectInboxFilter::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.*' => 'Filter status tidak dikenal.'];
    }

    public function filter(): ArchitectInboxFilter
    {
        return ArchitectInboxFilter::tryFrom((string) $this->validated('status')) ?? ArchitectInboxFilter::Requested;
    }
}
