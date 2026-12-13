<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Http\Resources\ChatWidgetConversationResource;
use App\Modules\Consultation\Services\ChatWidgetService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatWidgetController extends Controller
{
    public function __construct(private readonly ChatWidgetService $widget) {}

    public function index(Request $request): JsonResponse
    {
        $conversations = $this->widget->conversationsFor($request->user());

        return response()->json([
            'data' => ChatWidgetConversationResource::collection($conversations)->resolve($request),
            'meta' => ['total_unread' => (int) $conversations->sum('unread_count')],
        ]);
    }
}
