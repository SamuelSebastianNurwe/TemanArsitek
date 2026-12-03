<?php

namespace App\Modules\Consultation\Events;

use App\Modules\Consultation\Models\Consultation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Arsitek menanggapi pengajuan; status pada model membedakan terima dan tolak.
 */
final class ConsultationAnswered implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Consultation $consultation) {}
}
