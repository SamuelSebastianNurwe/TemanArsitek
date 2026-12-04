<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\ProofStorage;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProofController extends Controller
{
    public function __construct(private readonly ProofStorage $proofs) {}

    public function show(int $payment): StreamedResponse
    {
        $target = Payment::query()->findOrFail($payment);
        Gate::authorize('viewProof', $target);

        return $this->proofs->response($target);
    }
}
