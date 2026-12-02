<?php

namespace Tests\Feature;

use App\Models\Queue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QueueManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_publik_dapat_diakses_dan_menampilkan_antrian(): void
    {
        Queue::create([
            'queue_number' => 'A001',
            'patient_name' => 'Budi Santoso',
            'status'       => 'serving',
            'called_at'    => now(),
        ]);

        $response = $this->get(route('public.index'));

        $response->assertStatus(200);
        $response->assertSee('A001');
        $response->assertSee('Budi Santoso');
    }

    public function test_pengunjung_dapat_mengambil_nomor_antrian_secara_berurutan(): void
    {
        $this->post(route('public.take'), ['patient_name' => 'Pasien Pertama'])
            ->assertSessionHas('ticket', 'A001');

        $this->post(route('public.take'), ['patient_name' => 'Pasien Kedua'])
            ->assertSessionHas('ticket', 'A002');

        $this->assertDatabaseHas('queues', [
            'queue_number' => 'A001',
            'patient_name' => 'Pasien Pertama',
            'status'       => 'waiting',
        ]);

        $this->assertDatabaseHas('queues', [
            'queue_number' => 'A002',
            'patient_name' => 'Pasien Kedua',
            'status'       => 'waiting',
        ]);
    }

    public function test_endpoint_api_realtime_mengembalikan_json_yang_sesuai(): void
    {
        Queue::create([
            'queue_number' => 'A001',
            'patient_name' => 'Pasien Aktif',
            'status'       => 'serving',
            'called_at'    => now(),
        ]);

        Queue::create([
            'queue_number' => 'A002',
            'patient_name' => 'Pasien Tunggu',
            'status'       => 'waiting',
        ]);

        $response = $this->getJson(route('public.status'));

        $response->assertStatus(200)
            ->assertJsonPath('current.queue_number', 'A001')
            ->assertJsonPath('waiting_count', 1)
            ->assertJsonPath('waiting.0.queue_number', 'A002');
    }

    public function test_tamu_tidak_dapat_mengakses_panel_dan_kontrol_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->post(route('admin.next'))->assertRedirect(route('login'));
        $this->post(route('admin.prev'))->assertRedirect(route('login'));
    }

    public function test_admin_dapat_login_dan_menjalankan_navigasi_next_serta_prev(): void
    {
        $admin = User::create([
            'name'     => 'Admin Loket 1',
            'email'    => 'admin@medika.com',
            'password' => Hash::make('password'),
        ]);

        $q1 = Queue::create(['queue_number' => 'A001', 'patient_name' => 'Pasien 1', 'status' => 'serving']);
        $q2 = Queue::create(['queue_number' => 'A002', 'patient_name' => 'Pasien 2', 'status' => 'waiting']);

        // Login admin
        $this->post(route('login.post'), [
            'email'    => 'admin@medika.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        // Navigasi Next: A001 selesai, A002 dipanggil
        $this->actingAs($admin)->post(route('admin.next'));
        $this->assertDatabaseHas('queues', ['id' => $q1->id, 'status' => 'completed']);
        $this->assertDatabaseHas('queues', ['id' => $q2->id, 'status' => 'serving', 'served_by' => $admin->id]);

        // Navigasi Prev: A002 kembali menunggu, A001 kembali dipanggil
        $this->actingAs($admin)->post(route('admin.prev'));
        $this->assertDatabaseHas('queues', ['id' => $q1->id, 'status' => 'serving']);
        $this->assertDatabaseHas('queues', ['id' => $q2->id, 'status' => 'waiting']);
    }
}