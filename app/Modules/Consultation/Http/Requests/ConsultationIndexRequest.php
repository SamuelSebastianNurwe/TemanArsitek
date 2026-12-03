<?php

namespace App\Modules\Consultation\Http\Requests;

use App\Modules\Consultation\Enums\ConsultationFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultationIndexRequest extends FormRequest
{
    protected $redirectRoute = 'consultation.client.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(ConsultationFilter::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.*' => 'Filter status tidak dikenal.'];
    }

    public function filter(): ConsultationFilter
    {
        return ConsultationFilter::tryFrom((string) $this->validated('status')) ?? ConsultationFilter::Open;
    }
}
