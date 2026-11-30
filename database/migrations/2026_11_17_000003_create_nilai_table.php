<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNilaiTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('nilai')) {
            Schema::create('nilai', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswa')->onDelete('cascade');
                $table->unsignedBigInteger('guru_id')->index();
                $table->string('mata_pelajaran');
                $table->string('kelas');
                $table->string('semester');
                $table->decimal('nilai_tugas', 5, 2)->default(0);
                $table->decimal('nilai_uts', 5, 2)->default(0);
                $table->decimal('nilai_uas', 5, 2)->default(0);
                $table->decimal('nilai_akhir', 5, 2)->default(0);
                $table->string('predikat', 2)->nullable();
                $table->text('catatan')->nullable();
                $table->enum('status', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
                $table->unsignedBigInteger('verified_by')->nullable()->index();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('nilai');
    }
}
