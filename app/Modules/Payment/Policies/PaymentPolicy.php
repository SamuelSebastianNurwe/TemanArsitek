<?php

namespace App\Modules\Payment\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Models\Payment;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Auth\Access\Response;

class PaymentPolicy
{
    /**
     * Bukti transfer memuat data rekening: hanya admin dan klien pengunggah (arsitek tidak).
     */
    public function viewProof(User $user, Payment $payment): Response
    {
        $allowed = $user->hasRole(UserRole::Admin) || $payment->client_id === $user->id;

        return $allowed ? Response::allow() : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
