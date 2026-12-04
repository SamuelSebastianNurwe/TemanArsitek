<?php

namespace App\Modules\ProjectProgress\Http\Controllers\Api;

use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Support\AttachmentStorage;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentStorage $attachments) {}

    public function show(int $progress, int $index): StreamedResponse
    {
        $target = ProjectProgress::query()->with('booking')->findOrFail($progress);
        Gate::authorize('viewAttachment', $target);

        return $this->attachments->response($target, $index);
    }
}
