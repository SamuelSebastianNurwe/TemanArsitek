<?php

namespace App\Modules\Consultation\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Database\Factories\ConsultationMessageFactory;
use App\Modules\Consultation\Enums\AttachmentType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * consultation_id, sender_id, sender_role, dan kolom attachment_* hanya diisi oleh service (forceFill).
 */
#[UseFactory(ConsultationMessageFactory::class)]
class ConsultationMessage extends Model
{
    /** @use HasFactory<ConsultationMessageFactory> */
    use HasFactory;

    private const BYTES_PER_KB = 1024;

    private const EXTENSION_LABEL_MAX = 4;

    /**
     * @var list<string>
     */
    protected $fillable = ['body'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender_role' => MessageSenderRole::class,
            'consultation_id' => 'integer',
            'sender_id' => 'integer',
            'attachment_type' => AttachmentType::class,
            'attachment_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function hasAttachment(): bool
    {
        return $this->attachment_path !== null;
    }

    public function attachmentSizeLabel(): string
    {
        $kilobytes = (int) ceil(((int) $this->attachment_size) / self::BYTES_PER_KB);

        return $kilobytes >= self::BYTES_PER_KB
            ? str_replace(',0', '', number_format($kilobytes / self::BYTES_PER_KB, 1, ',', '.')).' MB'
            : $kilobytes.' KB';
    }

    /** Label jenis berkas untuk kartu dokumen, mis. PDF atau DOCX. */
    public function attachmentExtensionLabel(): string
    {
        $extension = strtoupper((string) pathinfo((string) $this->attachment_name, PATHINFO_EXTENSION));

        return $extension !== '' && strlen($extension) <= self::EXTENSION_LABEL_MAX ? $extension : 'FILE';
    }

    public function attachmentOpensInline(): bool
    {
        return $this->hasAttachment() && $this->attachment_type->opensInline((string) $this->attachment_mime);
    }

    public function isFrom(User $user): bool
    {
        return $this->sender_id !== null && $this->sender_id === $user->id;
    }
}
