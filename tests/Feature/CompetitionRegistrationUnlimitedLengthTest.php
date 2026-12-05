<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompetitionRegistrationUnlimitedLengthTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_and_advisor_identity_fields_accept_long_character_inputs(): void
    {
        Storage::fake('public');
        Mail::fake();

        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026',
            'start_date' => now()->addDays(14),
            'end_date' => now()->addDays(15),
            'location' => 'SMAN 1 Ciawi',
            'registration_fee' => 85000,
            'is_active' => true,
            'is_registration_open' => true,
            'display_mode' => 'active',
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'code' => 'LPP-MADYA-PA',
            'registration_fee' => 85000,
            'is_active' => true,
            'order_position' => 1,
        ]);

        $longSchoolName = str_repeat('SMP NEGERI 1 CIAWI KABUPATEN BOGOR UNIT PMR MADYA ', 7).'TIM UTAMA';
        $longAdvisorName = str_repeat('Bapak Pembina Dan Ibu Pelatih Pendamping Kontingen ', 7).'S.Pd., M.Pd.';
        $longAdvisorPhone = '0812-3456-7890 (Pembina 1) / 0813-9876-5432 (Pelatih 2) / 0857-1122-3344 (Official 3)';
        $longAddress = str_repeat('Jl. Raya Ciawi No. 123, Desa Bendungan, Kecamatan Ciawi, Kabupaten Bogor, Jawa Barat 16720 - ', 6);
        $advisorEmail = 'kontingen.pmr.madya.smpn1ciawibogor.official@sekolah.sch.id';

        $response = $this->post(route('lomba.store'), [
            'school_name' => $longSchoolName,
            'level' => 'Madya',
            'advisor_name' => $longAdvisorName,
            'advisor_phone' => $longAdvisorPhone,
            'advisor_email' => $advisorEmail,
            'school_address' => $longAddress,
            'categories' => [$category->id],
            'team_labels' => [
                $category->id => ['Regu A'],
            ],
            'payment_proof' => UploadedFile::fake()->image('bukti_transfer.jpg', 600, 800),
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $registration = CompetitionRegistration::first();
        $this->assertNotNull($registration);
        $this->assertSame(strtoupper(trim($longSchoolName)), $registration->school_name);
        $this->assertSame($longAdvisorName, $registration->advisor_name);
        $this->assertSame($longAdvisorPhone, $registration->advisor_phone);
        $this->assertSame($advisorEmail, $registration->advisor_email);
        $this->assertSame(trim($longAddress), $registration->school_address);
    }
}
