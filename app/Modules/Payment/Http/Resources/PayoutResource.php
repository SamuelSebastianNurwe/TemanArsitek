<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Payment\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payout
 */
class PayoutResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->whenLoaded('payment', fn () => $this->payment->reference()),
            'stage' => $this->whenLoaded('payment', fn () => $this->payment->stage->value),
            'stage_label' => $this->whenLoaded('payment', fn () => $this->payment->stage->label()),
            'amount' => $this->amount,
            'amount_label' => Rupiah::format($this->amount),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'transfer_reference' => $this->transfer_reference,
            'note' => $this->note,
            'architect' => $this->whenLoaded('architectProfile', fn () => [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
