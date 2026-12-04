<?php

namespace Tests\Feature\Auth;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Architect\Services\ArchitectProfileService;
use App\Modules\Auth\Database\Seeders\AdminUserSeeder;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Models\Favorite;
use App\Modules\Engagement\Models\Review;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Shared\Enums\UserRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function profileOf(string $email): ArchitectProfile
    {
        return User::where('email', $email)->firstOrFail()->architectProfile;
    }

    public function test_seeder_is_idempotent_and_creates_expected_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('role', UserRole::Admin)->count());
        $this->assertSame(7, User::where('role', UserRole::Architect)->count());
        $this->assertSame(7, User::where('role', UserRole::Client)->count());
        $this->assertSame(2, User::where('status', UserStatus::Inactive)->count());
        $this->assertTrue(Hash::check('password123', User::where('email', 'klien1@temanarsitek.test')->value('password')));
    }

    public function test_seeder_creates_standard_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expected = [
            'admin@temanarsitek.test' => UserRole::Admin,
            'arsitek@temanarsitek.test' => UserRole::Architect,
            'klien@temanarsitek.test' => UserRole::Client,
        ];
        foreach ($expected as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role, $email);
            $this->assertSame(UserStatus::Active, $user->status, $email);
            $this->assertTrue(Hash::check('password123', $user->password), $email);
        }
    }

    public function test_standard_architect_is_verified_and_complete(): void
    {
        $this->seed(DatabaseSeeder::class);

        $profile = $this->profileOf('arsitek@temanarsitek.test');

        $this->assertSame(VerificationStatus::Verified, $profile->verification_status);
        $this->assertSame([], app(ArchitectProfileService::class)->missingRequiredFields($profile->load('user')));
        $this->assertNotNull($profile->photo_url);
        $this->assertSame(1, $profile->verificationLogs()->count());
        $this->assertSame(VerificationDecision::Approved, $profile->verificationLogs()->first()->decision);
    }

    public function test_database_seeder_seeds_portfolios(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Portfolio::count());
        $this->assertSame(5, Portfolio::where('status', 'approved')->count());
    }

    public function test_database_seeder_seeds_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(11, Design::count());
        $this->assertSame(7, Design::publiclyVisible()->count());
        $this->assertSame(6, ServicePackage::count());
        $this->assertSame(42, Location::count());
        $this->assertSame(7, Category::count());
    }

    public function test_database_seeder_seeds_consultation_and_engagement(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(9, Consultation::count());
        $this->assertSame(4, Favorite::count());
        $this->assertSame(2, Review::published()->count());
    }

    public function test_seeder_no_longer_creates_legacy_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(User::whereIn('email', ['admin@example.com', 'test@example.com'])->exists());
    }

    public function test_admin_seeder_promotes_existing_account_without_changing_password(): void
    {
        User::factory()->create([
            'email' => config('teman_arsitek.admin.email'),
            'password' => Hash::make('lama12345'),
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', config('teman_arsitek.admin.email'))->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue(Hash::check('lama12345', $admin->password));
        $this->assertSame(1, User::count());
    }

    public function test_seeder_creates_architect_profiles_with_varied_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expected = [
            'arsitek1@temanarsitek.test' => VerificationStatus::Verified,
            'arsitek2@temanarsitek.test' => VerificationStatus::Pending,
            'arsitek3@temanarsitek.test' => VerificationStatus::Rejected,
            'arsitek4@temanarsitek.test' => VerificationStatus::Draft,
            'arsitek5@temanarsitek.test' => VerificationStatus::Draft,
            'arsitek.nonaktif@temanarsitek.test' => VerificationStatus::Verified,
        ];
        foreach ($expected as $email => $status) {
            $this->assertSame($status, $this->profileOf($email)->verification_status, $email);
        }

        foreach (['arsitek1', 'arsitek2', 'arsitek3', 'arsitek.nonaktif'] as $name) {
            $profile = $this->profileOf("{$name}@temanarsitek.test");
            $this->assertNotNull($profile->photo_url, $name);
            Storage::disk('public')->assertExists($profile->photo_url);
            $this->assertSame([], app(ArchitectProfileService::class)->missingRequiredFields($profile->load('user')), $name);
        }

        $this->assertNotNull($this->profileOf('arsitek2@temanarsitek.test')->submitted_at);
        $this->assertNotNull($this->profileOf('arsitek4@temanarsitek.test')->city);
        $this->assertNull($this->profileOf('arsitek4@temanarsitek.test')->photo_url);
        $this->assertNull($this->profileOf('arsitek5@temanarsitek.test')->city);

        $rejection = $this->profileOf('arsitek3@temanarsitek.test')->verificationLogs()->first();
        $this->assertSame(VerificationDecision::Rejected, $rejection->decision);
        $this->assertNotEmpty($rejection->reason);
        $this->assertSame(VerificationDecision::Approved, $this->profileOf('arsitek1@temanarsitek.test')->verificationLogs()->first()->decision);
    }

    public function test_seeded_demo_photo_is_a_real_png(): void
    {
        $this->seed(DatabaseSeeder::class);

        $bytes = Storage::disk('public')->get($this->profileOf('arsitek1@temanarsitek.test')->photo_url);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $bytes);
    }

    public function test_seeder_is_idempotent_and_keeps_manual_profiles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->profileOf('arsitek5@temanarsitek.test')->forceFill(['city' => 'Diisi manual'])->save();
        $logs = VerificationLog::count();
        $files = count(Storage::disk('public')->allFiles());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($logs, VerificationLog::count());
        $this->assertSame($files, count(Storage::disk('public')->allFiles()));
        $this->assertSame('Diisi manual', $this->profileOf('arsitek5@temanarsitek.test')->city);
        $this->assertSame(7, ArchitectProfile::count());
    }

    public function test_demo_architect_has_location(): void
    {
        $this->seed(DatabaseSeeder::class);

        $profile = $this->profileOf('arsitek@temanarsitek.test');

        $this->assertSame('Kota Bandung', $profile->location->label());
        $this->assertSame('Kota Bandung', $profile->city);
        $this->assertSame('Kabupaten Sumedang', $this->profileOf('arsitek2@temanarsitek.test')->location->label());
    }
}
