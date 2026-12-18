<?php

namespace Tests\Feature;

use App\Models\MemberRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberRegistrationBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_checkbox_select_all_and_can_bulk_delete_member_registrations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $reg1 = MemberRegistration::create([
            'full_name' => 'Calon Satu',
            'class_grade' => 'X-1',
            'phone' => '081200000001',
            'motivation' => 'Ingin belajar P3K',
            'status' => 'pending',
        ]);
        $reg2 = MemberRegistration::create([
            'full_name' => 'Calon Dua',
            'class_grade' => 'X-2',
            'phone' => '081200000002',
            'motivation' => 'Ingin aktif di PMR',
            'status' => 'verified',
        ]);
        $reg3 = MemberRegistration::create([
            'full_name' => 'Calon Tiga',
            'class_grade' => 'XI-1',
            'phone' => '081200000003',
            'motivation' => 'Relawan kemanusiaan',
            'status' => 'pending',
        ]);

        // Halaman menampilkan select-all & bulk delete form
        $this->actingAs($admin)
            ->get(route('admin.member-registrations.index'))
            ->assertOk()
            ->assertSee('select-all-registrations')
            ->assertSee('Hapus Terpilih')
            ->assertSee(route('admin.member-registrations.destroy-multiple'));

        // Hapus reg1 dan reg2 sekaligus
        $response = $this->actingAs($admin)
            ->delete(route('admin.member-registrations.destroy-multiple'), [
                'ids' => [$reg1->id, $reg2->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('member_registrations', ['id' => $reg1->id]);
        $this->assertDatabaseMissing('member_registrations', ['id' => $reg2->id]);
        $this->assertDatabaseHas('member_registrations', ['id' => $reg3->id]);
    }

    public function test_bulk_delete_validates_empty_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.member-registrations.destroy-multiple'), ['ids' => []])
            ->assertSessionHasErrors('ids');
    }
}
