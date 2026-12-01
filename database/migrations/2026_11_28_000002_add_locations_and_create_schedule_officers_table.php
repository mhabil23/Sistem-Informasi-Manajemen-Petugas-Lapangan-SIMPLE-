<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah origin_location & destination_location pada tabel schedules
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('origin_location')->nullable()->after('location')->comment('Lokasi Asal Perjalanan');
            $table->string('destination_location')->nullable()->after('origin_location')->comment('Lokasi Tujuan Perjalanan');
        });

        // 2. Buat tabel schedule_officers untuk manajemen multi-petugas dan alokasi jatah per orang
        Schema::create('schedule_officers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('member_type', 20)->default('mitra')->comment('mitra atau organik');
            $table->string('activity_role', 50)->nullable()->comment('PPL, PML, Pengawas Kabupaten, dll');
            $table->unsignedInteger('sample_quota')->default(0)->comment('Jatah kuota sampel petugas ini');
            $table->string('sample_unit', 50)->default('Rumah Tangga')->comment('Satuan sampel petugas');
            $table->unsignedInteger('perjadin_quota')->default(1)->comment('Jatah kuota perjadin petugas');
            $table->string('perjadin_unit', 20)->default('OK')->comment('OK (<=8 jam) atau OP (>8 jam)');
            $table->boolean('is_active')->default(true)->comment('Status keaktifan petugas pada jadwal ini');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'user_id']);
        });

        // 3. Migrasi data awal: jika ada schedule yang sudah memiliki officer_id, salin ke schedule_officers
        $existingSchedules = \Illuminate\Support\Facades\DB::table('schedules')->whereNotNull('officer_id')->get();
        foreach ($existingSchedules as $sched) {
            $user = \Illuminate\Support\Facades\DB::table('users')->where('id', $sched->officer_id)->first();
            $memberType = ($user && in_array($user->role ?? '', ['pegawai', 'admin', 'pimpinan'])) ? 'organik' : 'mitra';
            $activityRole = ($user && ($user->field_role ?? '') === 'PML') ? 'PML' : 'PPL';

            \Illuminate\Support\Facades\DB::table('schedule_officers')->updateOrInsert(
                ['schedule_id' => $sched->id, 'user_id' => $sched->officer_id],
                [
                    'member_type' => $memberType,
                    'activity_role' => $activityRole,
                    'sample_quota' => $sched->sample_quota ?? 0,
                    'sample_unit' => $sched->sample_unit ?? 'Rumah Tangga',
                    'perjadin_quota' => $sched->perjadin_quota ?? 1,
                    'perjadin_unit' => $sched->perjadin_unit ?? 'OK',
                    'is_active' => ($sched->officer_status ?? 'active') === 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Isi default origin_location dan destination_location dari kolom location yang sudah ada
        \Illuminate\Support\Facades\DB::table('schedules')->whereNull('origin_location')->update([
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
        ]);
        \Illuminate\Support\Facades\DB::table('schedules')->whereNull('destination_location')->update([
            'destination_location' => \Illuminate\Support\Facades\DB::raw('location'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_officers');

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['origin_location', 'destination_location']);
        });
    }
};
