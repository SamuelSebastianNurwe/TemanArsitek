<?php

namespace App\Modules\Booking\Http\Resources;

use App\Modules\Booking\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'package_name' => $this->package_name,
            'package_price_label' => $this->package_price_label,
            'design_title' => $this->design_title,
            'design_id' => $this->design_id,
            'site_location' => $this->site_location,
            'land_area' => $this->land_area,
            'building_area' => $this->building_area,
            'budget' => $this->budget,
            'requirements' => $this->requirements,
            'offer_amount' => $this->offer_amount,
            'offer_label' => $this->offerLabel(),
            'offer_scope' => $this->offer_scope,
            'offer_duration_days' => $this->offer_duration_days,
            'rejection_reason' => $this->rejection_reason,
            'cancellation_reason' => $this->cancellation_reason,
            'revision_note' => $this->revision_note,
            'dispute_reason' => $this->dispute_reason,
            'dispute_outcome' => $this->dispute_outcome?->value,
            'dispute_resolution' => $this->dispute_resolution,
            'architect' => $this->whenLoaded('architectProfile', fn () => $this->architectProfile === null ? null : [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'offer_accepted_at' => $this->offer_accepted_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completion_requested_at' => $this->completion_requested_at?->toIso8601String(),
            'settlement_paid_at' => $this->settlement_paid_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'disputed_at' => $this->disputed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
