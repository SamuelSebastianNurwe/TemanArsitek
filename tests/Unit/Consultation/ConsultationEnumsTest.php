<?php

namespace Tests\Unit\Consultation;

use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Enums\QuickTopic;
use PHPUnit\Framework\TestCase;

class ConsultationEnumsTest extends TestCase
{
    public function test_type_labels(): void
    {
        $this->assertSame('Tanya Singkat', ConsultationType::Quick->label());
        $this->assertSame('Konsultasi berbayar', ConsultationType::Paid->label());
    }

    public function test_status_labels_and_badges(): void
    {
        $expected = [
            'requested' => ['Menunggu tanggapan', 'warning'],
            'awaiting_payment' => ['Menunggu pembayaran', 'warning'],
            'active' => ['Berlangsung', 'success'],
            'completed' => ['Selesai', 'neutral'],
            'rejected' => ['Ditolak', 'danger'],
            'cancelled' => ['Dibatalkan', 'neutral'],
            'answered' => ['Dijawab sistem', 'info'],
        ];

        $this->assertCount(count($expected), ConsultationStatus::cases());

        foreach (ConsultationStatus::cases() as $status) {
            $this->assertSame($expected[$status->value][0], $status->label());
            $this->assertSame($expected[$status->value][1], $status->badgeVariant());
        }
    }

    public function test_open_statuses_has_three_values(): void
    {
        $this->assertEqualsCanonicalizing(
            [ConsultationStatus::Requested, ConsultationStatus::AwaitingPayment, ConsultationStatus::Active],
            ConsultationStatus::openStatuses(),
        );
    }

    public function test_only_active_accepts_messages(): void
    {
        foreach (ConsultationStatus::cases() as $status) {
            $this->assertSame($status === ConsultationStatus::Active, $status->acceptsMessages());
        }
    }

    public function test_sender_role_labels(): void
    {
        $this->assertSame('Klien', MessageSenderRole::Client->label());
        $this->assertSame('Arsitek', MessageSenderRole::Architect->label());
        $this->assertSame('Sistem Teman Arsitek', MessageSenderRole::System->label());
        $this->assertSame('info', MessageSenderRole::System->badgeVariant());
    }

    public function test_quick_topic_labels(): void
    {
        $this->assertCount(6, QuickTopic::cases());
        $this->assertSame('Perkiraan biaya jasa desain', QuickTopic::Cost->label());
        $this->assertSame('Lama pengerjaan desain', QuickTopic::Duration->label());
        $this->assertSame('Perizinan bangunan (PBG)', QuickTopic::Permit->label());
        $this->assertSame('Alur kerja dengan arsitek', QuickTopic::Process->label());
        $this->assertSame('Cara pembayaran', QuickTopic::Payment->label());
        $this->assertSame('Pertanyaan lain', QuickTopic::Other->label());
    }
}
