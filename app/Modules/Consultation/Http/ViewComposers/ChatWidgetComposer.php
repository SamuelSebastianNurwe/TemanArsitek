<?php

namespace App\Modules\Consultation\Http\ViewComposers;

use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menempelkan bubble chat mengambang ke layout publik dan arsitek tanpa mengubah layout milik Shared.
 */
class ChatWidgetComposer
{
    private const PUSHED_FLAG = 'consultation.chat_widget_pushed';

    public function __construct(private readonly Request $request) {}

    public function compose(View $view): void
    {
        if (! $this->shouldShow()) {
            return;
        }

        $this->request->attributes->set(self::PUSHED_FLAG, true);
        $factory = $view->getFactory();
        $factory->startPush('styles', '<link rel="stylesheet" href="'.e(asset('style/consultation-bubble.css')).'">');
        $factory->startPush('scripts', $factory->make('consultation::widget.bubble')->render());
    }

    private function shouldShow(): bool
    {
        $user = $this->request->user();

        return $user !== null
            && ($user->hasRole(UserRole::Client) || $user->hasRole(UserRole::Architect))
            && ! $this->request->routeIs('consultation.show')
            && ! $this->request->attributes->get(self::PUSHED_FLAG, false);
    }
}
