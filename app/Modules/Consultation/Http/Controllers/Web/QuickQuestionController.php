<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Http\Requests\AskQuickQuestionRequest;
use App\Modules\Consultation\Services\QuickQuestionService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuickQuestionController extends Controller
{
    private const ID_PATTERN = '/^[0-9]{1,18}$/';

    public function __construct(private readonly QuickQuestionService $quickQuestions) {}

    public function create(Request $request): View
    {
        $architectParam = $request->query('arsitek');
        abort_if($architectParam !== null && ! (is_string($architectParam) && preg_match(self::ID_PATTERN, $architectParam)), 404);

        return view('consultation::quick.create', [
            'architect' => $architectParam === null ? null : $this->quickQuestions->visibleArchitectOrFail((int) $architectParam),
            'quota' => $this->quickQuestions->quotaFor($request->user()),
            'topics' => QuickTopic::cases(),
        ]);
    }

    public function store(AskQuickQuestionRequest $request): RedirectResponse
    {
        $architect = $this->quickQuestions->findArchitect($request->architectId());

        // Sementara ke form; Task 6 mengalihkan ke consultation.show.
        $this->quickQuestions->ask($request->user(), $request->topic(), $request->question(), $architect);

        return redirect()
            ->route('consultation.quick.create', $architect === null ? [] : ['arsitek' => $architect->id])
            ->with('status', 'Pertanyaan terjawab. Lihat jawaban otomatis di bawah.');
    }
}
