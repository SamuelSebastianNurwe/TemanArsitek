<?php

namespace App\Modules\Consultation\Support;

use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\ConsultationMessage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menyusun pesan menjadi linimasa ala messenger: pemisah hari dan posisi gelembung dalam kelompok
 * (pesan beruntun dari pengirim yang sama dalam selang `chat_group_minutes`).
 */
final class ChatTimeline
{
    public const SINGLE = 'single';

    public const FIRST = 'first';

    public const MIDDLE = 'middle';

    public const LAST = 'last';

    /**
     * @param  Collection<int, ConsultationMessage>  $messages  urut naik
     * @return list<array{type: 'day', day: string, label: string}|array{type: 'message', message: ConsultationMessage, position: string}>
     */
    public static function build(Collection $messages): array
    {
        $items = [];
        $list = $messages->values();

        foreach ($list as $index => $message) {
            $previous = $list->get($index - 1);

            if ($previous === null || self::day($previous->created_at) !== self::day($message->created_at)) {
                $items[] = ['type' => 'day', 'day' => self::day($message->created_at), 'label' => self::dayLabel($message->created_at)];
            }

            $items[] = ['type' => 'message', 'message' => $message, 'position' => self::position($previous, $message, $list->get($index + 1))];
        }

        return $items;
    }

    public static function senderKey(ConsultationMessage $message): string
    {
        return $message->sender_role->value.':'.($message->sender_id ?? 0);
    }

    public static function day(CarbonInterface $moment): string
    {
        return LocalTime::of($moment)->format('Y-m-d');
    }

    public static function dayLabel(CarbonInterface $moment): string
    {
        $moment = LocalTime::of($moment);

        return match (true) {
            $moment->isToday() => 'Hari ini',
            $moment->isYesterday() => 'Kemarin',
            default => $moment->locale('id')->translatedFormat('j M Y'),
        };
    }

    public static function groupGapSeconds(): int
    {
        return (int) config('teman_arsitek.consultation.chat_group_minutes') * 60;
    }

    public static function joins(?ConsultationMessage $earlier, ?ConsultationMessage $later): bool
    {
        return $earlier !== null && $later !== null
            && $earlier->sender_role !== MessageSenderRole::System
            && self::senderKey($earlier) === self::senderKey($later)
            && self::day($earlier->created_at) === self::day($later->created_at)
            && $earlier->created_at->diffInSeconds($later->created_at) <= self::groupGapSeconds();
    }

    private static function position(?ConsultationMessage $previous, ConsultationMessage $message, ?ConsultationMessage $next): string
    {
        $joinsPrevious = self::joins($previous, $message);
        $joinsNext = self::joins($message, $next);

        return match (true) {
            $joinsPrevious && $joinsNext => self::MIDDLE,
            $joinsPrevious => self::LAST,
            $joinsNext => self::FIRST,
            default => self::SINGLE,
        };
    }
}
