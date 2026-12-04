<?php

namespace App\Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Data pengirim dan bukti transfer. Nominal tidak diterima dari klien (ditetapkan sistem).
 */
class SubmitPaymentRequest extends FormRequest
{
    private const BANK_MAX = 60;

    private const ACCOUNT_NAME_MAX = 100;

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
            'sender_bank' => ['required', 'string', 'max:'.self::BANK_MAX],
            'sender_account_name' => ['required', 'string', 'max:'.self::ACCOUNT_NAME_MAX],
            'transferred_on' => ['required', 'date', 'before_or_equal:today'],
            'proof' => [
                'required',
                'file',
                'mimes:'.config('teman_arsitek.payment.proof_mimes'),
                'max:'.config('teman_arsitek.uploads.max_image_kb'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = intdiv((int) config('teman_arsitek.uploads.max_image_kb'), 1024);

        return [
            'sender_bank.required' => 'Nama bank pengirim wajib diisi.',
            'sender_bank.max' => 'Nama bank maksimal :max karakter.',
            'sender_account_name.required' => 'Nama pemilik rekening wajib diisi.',
            'sender_account_name.max' => 'Nama pemilik rekening maksimal :max karakter.',
            'transferred_on.required' => 'Tanggal transfer wajib diisi.',
            'transferred_on.date' => 'Tanggal transfer tidak valid.',
            'transferred_on.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
            'proof.required' => 'Unggah bukti transfer.',
            'proof.file' => 'Unggah bukti transfer.',
            'proof.mimes' => 'Format bukti harus JPG atau PNG.',
            'proof.max' => "Ukuran bukti maksimal {$maxMb} MB.",
            'proof.uploaded' => "Bukti gagal diunggah. Pastikan ukurannya maksimal {$maxMb} MB.",
        ];
    }

    /**
     * @return array{sender_bank: string, sender_account_name: string, transferred_on: string}
     */
    public function senderData(): array
    {
        return [
            'sender_bank' => (string) $this->validated('sender_bank'),
            'sender_account_name' => (string) $this->validated('sender_account_name'),
            'transferred_on' => (string) $this->validated('transferred_on'),
        ];
    }

    public function proof(): UploadedFile
    {
        return $this->file('proof');
    }
}
