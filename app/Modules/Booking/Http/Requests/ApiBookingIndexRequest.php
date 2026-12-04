<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\ArchitectBookingFilter;
use App\Modules\Booking\Enums\BookingFilter;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter daftar pesanan API; nilai yang sah bergantung pada peran
 * (klien: filter=open|closed|all, arsitek: filter=pending|offered|active|closed|all, admin: status=status pesanan|all).
 */
class ApiBookingIndexRequest extends FormRequest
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
        if ($this->isAdmin()) {
            return ['status' => ['nullable', Rule::in([...array_column(BookingStatus::cases(), 'value'), AdminBookingIndexRequest::ALL_STATUSES])]];
        }

        $enum = $this->isArchitect() ? ArchitectBookingFilter::class : BookingFilter::class;

        return ['filter' => ['nullable', Rule::enum($enum)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.*' => 'Filter pesanan tidak dikenal.',
            'status.*' => 'Status pesanan tidak dikenal.',
        ];
    }

    public function isArchitect(): bool
    {
        return $this->user()?->role === UserRole::Architect;
    }

    public function isAdmin(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    public function clientFilter(): BookingFilter
    {
        return BookingFilter::tryFrom((string) $this->validated('filter')) ?? BookingFilter::Open;
    }

    public function architectFilter(): ArchitectBookingFilter
    {
        return ArchitectBookingFilter::tryFrom((string) $this->validated('filter')) ?? ArchitectBookingFilter::Pending;
    }

    public function adminStatus(): ?BookingStatus
    {
        return BookingStatus::tryFrom((string) $this->validated('status'));
    }
}
