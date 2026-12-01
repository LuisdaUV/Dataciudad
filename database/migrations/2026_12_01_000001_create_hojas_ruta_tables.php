<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('hojas_ruta', function(Blueprint $t){$t->id();$t->foreignId('encuestador_id')->constrained('users')->cascadeOnDelete();$t->foreignId('creado_por')->constrained('users')->cascadeOnDelete();$t->string('estado')->default('generada');$t->date('fecha_programada');$t->timestamp('entregada_en')->nullable();$t->foreignId('entregada_por')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();});
  Schema::create('hoja_ruta_solicitud', function(Blueprint $t){$t->id();$t->foreignId('hoja_ruta_id')->constrained('hojas_ruta')->cascadeOnDelete();$t->foreignId('solicitud_id')->constrained('solicituds')->cascadeOnDelete();$t->unsignedSmallInteger('orden');$t->timestamps();$t->unique(['hoja_ruta_id','solicitud_id']);});
 }
 public function down(): void {Schema::dropIfExists('hoja_ruta_solicitud');Schema::dropIfExists('hojas_ruta');}
};
