<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateArsipTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('arsip')) {
            Schema::create('arsip', function (Blueprint $table) {
                $table->id();
                $table->string('judul');
                $table->enum('jenis', ['Rapor', 'PPDB', 'Surat', 'Nilai', 'Absensi', 'Lainnya']);
                $table->string('kelas')->nullable();
                $table->string('semester')->nullable();
                $table->string('tahun_ajaran')->nullable();
                $table->string('nama_file');
                $table->string('path_file');
                $table->string('ukuran_file')->nullable();
                $table->string('format_file', 10)->nullable();
                $table->text('keterangan')->nullable();
                $table->unsignedBigInteger('diarsip_oleh')->index();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('arsip');
    }
}
