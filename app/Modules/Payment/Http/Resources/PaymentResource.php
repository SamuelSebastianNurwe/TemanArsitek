<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Payment\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference(),
            'type' => $this->payableType()->value,
            'stage' => $this->stage->value,
            'stage_label' => $this->stage->label(),
            'amount' => $this->amount,
            'amount_label' => Rupiah::format($this->amount),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'sender_bank' => $this->sender_bank,
            'sender_account_name' => $this->sender_account_name,
            'transferred_on' => $this->transferred_on->toDateString(),
            'rejection_reason' => $this->rejection_reason,
            'proof_url' => $this->when(
                Gate::allows('viewProof', $this->resource),
                fn () => url("api/v1/payment/payments/{$this->id}/proof"),
            ),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'architect' => $this->whenLoaded('architectProfile', fn () => [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'payout' => $this->whenLoaded('payout', fn () => $this->payout === null ? null : [
                'status' => $this->payout->status->value,
                'status_label' => $this->payout->status->label(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
