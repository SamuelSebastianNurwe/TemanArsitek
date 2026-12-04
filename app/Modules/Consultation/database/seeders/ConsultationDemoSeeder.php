<?php

namespace App\Modules\Consultation\Database\Seeders;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Services\QuickQuestionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konsultasi demo memakai akun AuthSeeder dan paket CatalogDemoSeeder. Dilewati bila klien demo
 * sudah punya konsultasi, sehingga data manual tidak ditimpa dan seeder aman diulang.
 */
class ConsultationDemoSeeder extends Seeder
{
    private const CLIENT = 'klien@temanarsitek.test';

    private const ARCHITECT = 'arsitek@temanarsitek.test';

    private const ARCHITECT_SECOND = 'arsitek1@temanarsitek.test';

    private const PACKAGE_ONE_HOUR = 'Konsultasi Desain 60 Menit';

    private const PACKAGE_ONLINE = 'Konsultasi Online 45 Menit';

    private const REJECTION_REASON = 'Jadwal saya penuh bulan ini.';

    private const CLOSING_MESSAGE = 'Klien menandai konsultasi selesai. Percakapan ditutup.';

    private const REJECTION_MESSAGE = 'Pengajuan ditolak oleh arsitek. Alasan: '.self::REJECTION_REASON;

    private const QUICK_QUESTION_COST = 'Berapa kira-kira biaya jasa desain rumah tipe 45?';

    private const QUICK_QUESTION_PERMIT = 'Dokumen apa saja yang perlu disiapkan untuk mengurus PBG rumah tinggal?';

    /**
     * Konsultasi berbayar: [klien, arsitek, paket, topik, status, [[pengirim, isi], ...]] dengan pengirim
     * c = klien, a = arsitek, s = sistem. Alasan penolakan hanya untuk status ditolak.
     *
     * @var list<array{0: string, 1: string, 2: string|null, 3: string, 4: ConsultationStatus, 5: list<array{0: string, 1: string}>}>
     */
    private const PAID = [
        [self::CLIENT, self::ARCHITECT, self::PACKAGE_ONE_HOUR, 'Renovasi dapur rumah tipe 45', ConsultationStatus::Completed, [
            ['c', 'Selamat siang, saya ingin merenovasi dapur rumah tipe 45 agar terasa lebih lega.'],
            ['a', 'Siang, terima kasih. Berapa ukuran dapur sekarang dan apakah dinding boleh dibongkar?'],
            ['c', 'Ukurannya 2 x 3 m. Dinding ke ruang makan boleh dibongkar, tetapi dinding samping tetap.'],
            ['a', 'Saya sarankan konsep dapur terbuka dengan kitchen island kecil dan bukaan jendela di sisi utara.'],
            ['c', 'Terima kasih, penjelasannya jelas. Saran tata letaknya langsung saya pakai.'],
            ['s', self::CLOSING_MESSAGE],
        ]],
        [self::CLIENT, self::ARCHITECT_SECOND, self::PACKAGE_ONLINE, 'Rumah tumbuh di lahan 6 x 15 m', ConsultationStatus::Active, [
            ['c', 'Halo, saya punya lahan 6 x 15 m dan ingin membangun rumah bertahap.'],
            ['a', 'Halo, boleh. Tahap pertama dibuat untuk berapa kamar tidur?'],
            ['c', 'Dua kamar tidur dulu, nanti lantai dua ditambah saat anak sudah besar.'],
            ['a', 'Baik, struktur pondasi dan tangga dipersiapkan dari awal supaya penambahan lantai tidak membongkar bangunan.'],
        ]],
        [self::CLIENT, self::ARCHITECT, self::PACKAGE_ONE_HOUR, 'Desain fasad rumah dua lantai', ConsultationStatus::Requested, [
            ['c', 'Saya butuh masukan desain fasad rumah dua lantai dengan lebar muka 8 meter.'],
        ]],
        ['klien1@temanarsitek.test', self::ARCHITECT, self::PACKAGE_ONE_HOUR, 'Konsultasi tata letak kos-kosan', ConsultationStatus::AwaitingPayment, [
            ['c', 'Saya ingin membangun kos-kosan 8 kamar di lahan 10 x 20 m, mohon saran tata letaknya.'],
            ['s', 'Pengajuan diterima arsitek. Silakan lakukan pembayaran DP agar percakapan dibuka.'],
        ]],
        ['klien2@temanarsitek.test', self::ARCHITECT_SECOND, self::PACKAGE_ONLINE, 'Rumah di Lembang', ConsultationStatus::Rejected, [
            ['c', 'Saya berencana membangun rumah peristirahatan di Lembang dan ingin berdiskusi soal desainnya.'],
            ['s', self::REJECTION_MESSAGE],
        ]],
        ['klien3@temanarsitek.test', self::ARCHITECT, self::PACKAGE_ONE_HOUR, 'Perluasan kamar tidur', ConsultationStatus::Completed, [
            ['c', 'Saya ingin memperluas kamar tidur ke arah belakang, apakah struktur rumah masih aman?'],
            ['a', 'Perlu dicek jarak antar kolom dan kondisi pondasi. Kirimkan denah lama Anda, nanti saya jelaskan.'],
            ['s', self::CLOSING_MESSAGE],
        ]],
        ['klien4@temanarsitek.test', self::ARCHITECT_SECOND, self::PACKAGE_ONLINE, 'Desain carport', ConsultationStatus::Completed, [
            ['c', 'Saya butuh desain carport untuk dua mobil di depan rumah yang lebarnya 7 meter.'],
            ['a', 'Carport bisa memakai atap kanopi baja ringan dengan kemiringan kecil agar hemat biaya.'],
            ['s', self::CLOSING_MESSAGE],
        ]],
    ];

    public function run(): void
    {
        $client = $this->userByEmail(self::CLIENT);

        if ($client === null || Consultation::query()->where('client_id', $client->id)->exists()) {
            return;
        }

        foreach (self::PAID as [$clientEmail, $architectEmail, $packageName, $topic, $status, $messages]) {
            $this->seedPaid($clientEmail, $architectEmail, $packageName, $topic, $status, $messages);
        }

        $this->seedQuick(QuickTopic::Cost, self::QUICK_QUESTION_COST, self::ARCHITECT);
        $this->seedQuick(QuickTopic::Permit, self::QUICK_QUESTION_PERMIT, null);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $messages
     */
    private function seedPaid(string $clientEmail, string $architectEmail, string $packageName, string $topic, ConsultationStatus $status, array $messages): void
    {
        $client = $this->userByEmail($clientEmail);
        $architect = $this->userByEmail($architectEmail)?->architectProfile;
        $package = $architect?->servicePackages()->where('name', $packageName)->first();

        if ($client === null || $architect === null || $package === null) {
            return;
        }

        DB::transaction(function () use ($client, $architect, $package, $topic, $status, $messages) {
            $consultation = $this->createPaid($client, $architect, $package, $topic, $status);
            $lastIds = $this->appendMessages($consultation, $client, $architect, $messages);

            $consultation->forceFill([
                'last_message_at' => now()->subHours(2),
                'client_last_read_message_id' => $lastIds['client'],
                'architect_last_read_message_id' => $lastIds['architect'],
            ])->save();
        });
    }

    private function createPaid(User $client, ArchitectProfile $architect, ServicePackage $package, string $topic, ConsultationStatus $status): Consultation
    {
        $consultation = new Consultation;
        $consultation->forceFill([
            'type' => ConsultationType::Paid,
            'status' => $status,
            'client_id' => $client->id,
            'architect_id' => $architect->id,
            'service_id' => $package->id,
            'package_name' => $package->name,
            'price' => $package->price_min,
            'topic' => $topic,
            'rejection_reason' => $status === ConsultationStatus::Rejected ? self::REJECTION_REASON : null,
            ...$this->stageTimestamps($status),
        ])->save();

        return $consultation;
    }

    /**
     * @return array<string, mixed>
     */
    private function stageTimestamps(ConsultationStatus $status): array
    {
        $responded = in_array($status, [ConsultationStatus::AwaitingPayment, ConsultationStatus::Active, ConsultationStatus::Completed, ConsultationStatus::Rejected], true);
        $paid = in_array($status, [ConsultationStatus::Active, ConsultationStatus::Completed], true);

        return [
            'responded_at' => $responded ? now()->subDays(3) : null,
            'paid_at' => $paid ? now()->subDays(2) : null,
            'started_at' => $paid ? now()->subDays(2) : null,
            'completed_at' => $status === ConsultationStatus::Completed ? now()->subDay() : null,
        ];
    }

    /**
     * Pesan aktif: pesan arsitek terakhir belum dibaca klien, penanda baca pihak lain mengikuti pesan terakhir.
     *
     * @param  list<array{0: string, 1: string}>  $messages
     * @return array{client: int, architect: int}
     */
    private function appendMessages(Consultation $consultation, User $client, ArchitectProfile $architect, array $messages): array
    {
        $ids = [];
        $lastId = 0;

        foreach ($messages as $index => [$sender, $body]) {
            $saved = match ($sender) {
                'c' => $consultation->appendMessage(MessageSenderRole::Client, $client->id, $body),
                'a' => $consultation->appendMessage(MessageSenderRole::Architect, $architect->user_id, $body),
                default => $consultation->appendMessage(MessageSenderRole::System, null, $body),
            };
            $ids[$index] = $saved->id;
            $lastId = $saved->id;
        }

        $unreadForClient = $consultation->status === ConsultationStatus::Active;
        $clientRead = $unreadForClient ? $ids[count($ids) - 2] : $lastId;

        return ['client' => $clientRead, 'architect' => $lastId];
    }

    private function seedQuick(QuickTopic $topic, string $question, ?string $architectEmail): void
    {
        $client = $this->userByEmail(self::CLIENT);
        $architect = $architectEmail === null ? null : $this->userByEmail($architectEmail)?->architectProfile;

        if ($client !== null) {
            app(QuickQuestionService::class)->ask($client, $topic, $question, $architect);
        }
    }

    private function userByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }
}
