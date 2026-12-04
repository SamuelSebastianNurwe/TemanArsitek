<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogDemoSeeder;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Consultation\Database\Seeders\ConsultationDemoSeeder;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultationDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function seedDemo(): void
    {
        $this->seed([
            AuthSeeder::class,
            ArchitectProfileSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            CatalogDemoSeeder::class,
            ConsultationDemoSeeder::class,
        ]);
    }

    private function consultationOn(string $topic): Consultation
    {
        return Consultation::where('topic', $topic)->firstOrFail();
    }

    public function test_seeds_demo_consultations(): void
    {
        $this->seedDemo();

        $this->assertSame(9, Consultation::count());
        $this->assertSame(7, Consultation::where('type', ConsultationType::Paid)->count());
        $this->assertSame(2, Consultation::where('type', ConsultationType::Quick)->count());

        $expected = [
            'Renovasi dapur rumah tipe 45' => [ConsultationStatus::Completed, 6],
            'Rumah tumbuh di lahan 6 x 15 m' => [ConsultationStatus::Active, 4],
            'Desain fasad rumah dua lantai' => [ConsultationStatus::Requested, 1],
            'Konsultasi tata letak kos-kosan' => [ConsultationStatus::AwaitingPayment, 2],
            'Rumah di Lembang' => [ConsultationStatus::Rejected, 2],
            'Perluasan kamar tidur' => [ConsultationStatus::Completed, 3],
            'Desain carport' => [ConsultationStatus::Completed, 3],
        ];
        foreach ($expected as $topic => [$status, $messages]) {
            $consultation = $this->consultationOn($topic);
            $this->assertSame($status, $consultation->status, $topic);
            $this->assertSame($messages, $consultation->messages()->count(), $topic);
        }
        $this->assertSame('Jadwal saya penuh bulan ini.', $this->consultationOn('Rumah di Lembang')->rejection_reason);
    }

    public function test_demo_client_has_one_unread_message_in_active_consultation(): void
    {
        $this->seedDemo();

        $client = User::where('email', 'klien@temanarsitek.test')->firstOrFail();
        $unread = Consultation::forClient($client)->withUnreadFor($client)->get()->pluck('unread_count', 'topic');

        $this->assertSame(1, (int) $unread['Rumah tumbuh di lahan 6 x 15 m']);
        $this->assertSame(1, (int) $unread->filter()->count());
    }

    public function test_quick_questions_belong_to_demo_client(): void
    {
        $this->seedDemo();

        $client = User::where('email', 'klien@temanarsitek.test')->firstOrFail();
        $quick = Consultation::quick()->get();

        $this->assertCount(2, $quick);
        $this->assertSame([$client->id], $quick->pluck('client_id')->unique()->all());
        $this->assertSame(1, $quick->whereNull('architect_id')->count());
        $this->assertTrue($quick->every(fn (Consultation $c) => $c->status === ConsultationStatus::Answered));
    }

    public function test_is_idempotent(): void
    {
        $this->seedDemo();
        $counts = [Consultation::count(), ConsultationMessage::count()];

        $this->seed(ConsultationDemoSeeder::class);

        $this->assertSame($counts, [Consultation::count(), ConsultationMessage::count()]);
    }
}
