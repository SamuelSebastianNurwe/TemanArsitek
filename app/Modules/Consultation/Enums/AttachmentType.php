<?php

namespace App\Modules\Consultation\Enums;

enum AttachmentType: string
{
    case Image = 'image';
    case Video = 'video';
    case Document = 'document';

    public static function fromMime(string $mime): self
    {
        return match (true) {
            str_starts_with($mime, 'video/') => self::Video,
            str_starts_with($mime, 'image/') => self::Image,
            default => self::Document,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Image => 'Gambar',
            self::Video => 'Video',
            self::Document => 'Dokumen',
        };
    }

    /** PDF dapat dibuka langsung di peramban; berkas Word selalu diunduh. */
    public function opensInline(string $mime): bool
    {
        return $this !== self::Document || $mime === 'application/pdf';
    }
}
