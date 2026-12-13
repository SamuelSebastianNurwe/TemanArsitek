<?php

namespace App\Modules\Consultation\Http\Requests;

use App\Modules\Consultation\Enums\AttachmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * Pesan berisi teks, lampiran (gambar, video, atau dokumen PDF/Word), atau keduanya.
 */
class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'required_without:attachment', 'string', 'max:'.$this->config('message_max_length')],
            'attachment' => ['nullable', 'file', 'mimes:'.$this->allowedMimes(), 'max:'.$this->config('attachment_video_max_kb')],
        ];
    }

    /**
     * Gambar dan dokumen punya batas lebih kecil daripada video, jadi diperiksa setelah jenis berkas diketahui.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $file = $this->file('attachment');

            if ($validator->errors()->has('attachment') || ! $file instanceof UploadedFile) {
                return;
            }

            $type = AttachmentType::fromMime((string) $file->getMimeType());
            $limitKey = match ($type) {
                AttachmentType::Image => 'attachment_image_max_kb',
                AttachmentType::Document => 'attachment_document_max_kb',
                AttachmentType::Video => null,
            };
            $maxKb = $limitKey === null ? null : (int) $this->config($limitKey);

            if ($maxKb !== null && $file->getSize() > $maxKb * 1024) {
                $validator->errors()->add('attachment', $type->label().' maksimal '.($maxKb / 1024).' MB.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required_without' => 'Pesan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal :max karakter.',
            'attachment.file' => 'Lampiran gagal diunggah. Coba lagi.',
            'attachment.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin terlalu besar.',
            'attachment.mimes' => 'Lampiran harus gambar (JPG, PNG), video (MP4, WEBM, MOV), atau dokumen (PDF, DOC, DOCX).',
            'attachment.max' => 'Video maksimal '.((int) $this->config('attachment_video_max_kb') / 1024).' MB.',
        ];
    }

    public function body(): string
    {
        return (string) $this->validated('body');
    }

    public function attachmentFile(): ?UploadedFile
    {
        $file = $this->file('attachment');

        return $file instanceof UploadedFile ? $file : null;
    }

    private function allowedMimes(): string
    {
        return implode(',', [
            $this->config('attachment_image_mimes'),
            $this->config('attachment_video_mimes'),
            $this->config('attachment_document_mimes'),
        ]);
    }

    private function config(string $key): mixed
    {
        return config('teman_arsitek.consultation.'.$key);
    }
}
