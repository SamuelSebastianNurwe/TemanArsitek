<?php

namespace App\Modules\Payment\Support;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;

/**
 * Tagihan yang dilihat Payment: satu pesanan atau satu konsultasi berbayar beserta tahap yang jatuh tempo.
 */
final readonly class Payable
{
    public function __construct(
        public PayableType $type,
        public int $id,
        public string $reference,
        public string $title,
        public int $clientId,
        public int $architectId,
        public string $architectName,
        public ?int $total,
        public ?PaymentStage $dueStage,
        public bool $onHold,
    ) {}

    public function amountDue(): ?int
    {
        if ($this->total === null || $this->dueStage === null) {
            return null;
        }

        return PaymentSplit::amountFor($this->dueStage, $this->total);
    }

    public function isPayable(): bool
    {
        return $this->dueStage !== null && ! $this->onHold;
    }
}
