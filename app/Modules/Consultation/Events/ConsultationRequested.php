<?php

namespace App\Modules\Consultation\Events;

use App\Modules\Consultation\Models\Consultation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class ConsultationRequested implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Consultation $consultation) {}
}
