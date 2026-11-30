<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEvaluasiTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('evaluasi')) {
            Schema::create('evaluasi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guru_id')->index();
                $table->string('kelas');
                $table->string('mata_pelajaran');
                $table->string('jenis_evaluasi');
                $table->string('semester');
                $table->integer('jumlah_siswa')->default(0);
                $table->text('deskripsi')->nullable();
                $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
                $table->text('catatan_admin')->nullable();
                $table->unsignedBigInteger('diproses_oleh')->nullable()->index();
                $table->timestamp('diproses_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('evaluasi');
    }
}
