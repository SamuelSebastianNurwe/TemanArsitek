<?php

namespace App\Modules\Consultation\Events;

use App\Modules\Consultation\Models\Consultation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Klien menutup konsultasi aktif; pemicu pelunasan untuk Payment (P-06).
 */
final class ConsultationCompleted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Consultation $consultation) {}
}
