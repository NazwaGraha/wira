<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class WinnerDecreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_and_download_winner_decree_as_pdf_and_docx_with_member_names(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-decree-test',
            'is_active' => true,
        ]);

        $ppWiraPa = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W5555',
            'school_name' => 'SMAN 1 CIAWI',
            'level' => 'Wira',
            'advisor_name' => 'Pembina PMR',
            'advisor_phone' => '081234567890',
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $ppWiraPa->id,
            'team_name' => 'SMAN 1 CIAWI Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-001',
            'is_active' => true,
            'members_list' => [
                ['name' => 'Andi Pratama'],
                ['name' => 'Budi Santoso'],
                ['name' => 'Citra Lestari'],
            ],
        ]);

        CompetitionScore::create([
            'competition_category_id' => $ppWiraPa->id,
            'competition_participant_team_id' => $team->id,
            'final_score' => 98.50,
            'rank' => 1,
            'points_earned' => 12,
        ]);

        // 1. Halaman Leaderboard menampilkan tombol SK Pemenang Lomba
        $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.index', ['level' => 'Wira']))
            ->assertOk()
            ->assertSee('SK Pemenang Lomba');

        // 2. Halaman Preview SK menampilkan header PMI resmi, nomor SK, nama sekolah & nama peserta regu
        $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree', [
                'event_id' => $event->id,
                'sk_number' => '169/SK/SUABHAKTIBERKARYA/PMR/XII/2026',
            ]))
            ->assertOk()
            ->assertSee('sk_header_pmi_official.png')
            ->assertSee('169/SK/SUABHAKTIBERKARYA/PMR/XII/2026')
            ->assertSee('SMAN 1 CIAWI')
            ->assertSee('Andi Pratama')
            ->assertSee('Budi Santoso')
            ->assertSee('Citra Lestari')
            ->assertSee('Abdul Hamid Saputra, S.Hum., M.Pd.')
            ->assertSee('Muhamad Fachri');

        // 2b. Halaman Cetak A4 Mandiri (tanpa layout sidebar admin) menampilkan SK + Lampiran penuh
        $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree.print', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('sk_header_pmi_official.png')
            ->assertSee('LAMPIRAN SURAT KEPUTUSAN')
            ->assertSee('SMAN 1 CIAWI')
            ->assertSee('Andi Pratama');

        // 3. Download PDF Resmi sukses (application/pdf)
        $pdfRes = $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree.pdf', ['event_id' => $event->id]));

        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // 4. Download Word (.docx) sukses dan mempertahankan header resmi asli (word/header1.xml) + nama peserta
        $docxRes = $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree.docx', ['event_id' => $event->id]));

        $docxRes->assertOk();
        $this->assertStringContainsString('wordprocessingml.document', (string) $docxRes->headers->get('content-type'));

        $file = $docxRes->getFile();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $this->assertNotFalse($zip->locateName('word/header1.xml'));
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('SMAN 1 CIAWI', $docXml);
        $this->assertStringContainsString('Andi Pratama', $docXml);
        $this->assertStringContainsString('Budi Santoso', $docXml);
    }

    public function test_admin_can_save_and_copy_multi_year_sk_template_per_edition_without_overwriting_previous_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $event2026 = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-2026-sk',
            'is_active' => false,
        ]);

        $event2027 = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya V 2027',
            'slug' => 'sbb-2027-sk',
            'is_active' => true,
        ]);

        // Simpan template khusus tahun 2027 dengan 3 pejabat penandatangan
        $this->actingAs($admin)
            ->post(route('admin.competition-leaderboard.winner-decree.save'), [
                'event_id' => $event2027->id,
                'sk_number' => '001/SK/SUABHAKTIBERKARYA/PMR/XII/2027',
                'title_lines' => "PENGESAHAN PEMENANG\nLOMBA SUA BHAKTI BERKARYA V\nPMR UNIT SMAN 1 CIAWI PERIODE 2027",
                'city' => 'Bogor',
                'decree_date' => '18 Desember 2027',
                'menimbang' => "Pertimbangan baru tahun 2027.\nPenghargaan peserta 2027.",
                'mengingat' => "AD-ART PMI Terbaru 2027.\nProgram Kerja 2027.",
                'memperhatikan' => 'Hasil penilaian dewan juri SBB V 2027.',
                'menetapkan' => "Pertama: Menetapkan pemenang SBB V 2027.\nKedua: Keputusan bersifat final.",
                'signer_roles' => ['Pembina PMR,', 'Ketua Pelaksana,', 'Kepala SMAN 1 Ciawi,'],
                'signer_names' => ['Drs. Ahmad Fauzi, M.Pd.', 'Siti Rahmawati', 'H. Kepala Sekolah, M.Pd.'],
                'signer_ids' => ['NIP. 19740512', 'NIS. 24250109', 'NIP. 19690101'],
                'max_rank' => 5,
                'show_members' => 1,
                'show_pmr_favorite' => 1,
                'show_juara_umum' => 1,
            ])
            ->assertRedirect(route('admin.competition-leaderboard.winner-decree', ['event_id' => $event2027->id]))
            ->assertSessionHas('success');

        // Cek 2027 memakai template baru (termasuk pejabat ke-3), sedangkan 2026 tetap default 2026!
        $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree.print', ['event_id' => $event2027->id]))
            ->assertOk()
            ->assertSee('001/SK/SUABHAKTIBERKARYA/PMR/XII/2027')
            ->assertSee('Drs. Ahmad Fauzi, M.Pd.')
            ->assertSee('H. Kepala Sekolah, M.Pd.');

        $this->actingAs($admin)
            ->get(route('admin.competition-leaderboard.winner-decree.print', ['event_id' => $event2026->id]))
            ->assertOk()
            ->assertSee('169/SK/SUABHAKTIBERKARYA/PMR/XII/2026')
            ->assertDontSee('Drs. Ahmad Fauzi, M.Pd.');

        // Salin template dari 2027 ke 2026
        $this->actingAs($admin)
            ->post(route('admin.competition-leaderboard.winner-decree.copy'), [
                'event_id' => $event2026->id,
                'source_event_id' => $event2027->id,
            ])
            ->assertRedirect(route('admin.competition-leaderboard.winner-decree', ['event_id' => $event2026->id]))
            ->assertSessionHas('success');

        $this->assertSame(
            '001/SK/SUABHAKTIBERKARYA/PMR/XII/2027',
            $event2026->fresh()->winner_decree_config['sk_number']
        );
    }
}
