<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/** SRS 3.3: mahasiswa dapat melihat dan mengubah biodata (data kontak). */
class BiodataTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
    }

    public function test_student_can_update_own_contact_data(): void
    {
        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->get(route('mahasiswa.biodata.edit'))
            ->assertOk();

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->put(route('mahasiswa.biodata.update'), ['alamat' => 'Jl. Baru 1', 'no_telp' => '0812 3456 7890'])
            ->assertRedirect(route('mahasiswa.biodata.index'));

        $this->assertDatabaseHas('mahasiswas', ['id' => $this->andi()->id, 'alamat' => 'Jl. Baru 1']);
    }

    public function test_student_cannot_change_academic_identity_through_biodata_form(): void
    {
        $nimAwal = $this->andi()->nim;
        $doswalAwal = $this->andi()->doswal_id;

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->put(route('mahasiswa.biodata.update'), [
                'alamat' => 'Jl. Baru 1',
                'no_telp' => '081234567890',
                'nim' => 9999999,
                'doswal_id' => 999,
            ]);

        $this->assertSame($nimAwal, $this->andi()->nim);
        $this->assertSame($doswalAwal, $this->andi()->doswal_id);
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->put(route('mahasiswa.biodata.update'), ['alamat' => 'Jl. Baru 1', 'no_telp' => '<script>'])
            ->assertSessionHasErrors('no_telp');
    }
}
