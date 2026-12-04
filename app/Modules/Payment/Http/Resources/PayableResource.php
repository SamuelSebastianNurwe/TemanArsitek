<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Payment\Support\Payable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Payable $resource
 */
class PayableResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payable = $this->resource;
        $amountDue = $payable->amountDue();

        return [
            'type' => $payable->type->value,
            'id' => $payable->id,
            'reference' => $payable->reference,
            'title' => $payable->title,
            'architect' => $payable->architectName,
            'stage' => $payable->dueStage?->value,
            'stage_label' => $payable->dueStage?->label(),
            'total' => $payable->total,
            'amount_due' => $amountDue,
            'amount_due_label' => $amountDue === null ? null : Rupiah::format($amountDue),
            'on_hold' => $payable->onHold,
        ];
    }
}
