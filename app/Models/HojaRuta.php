<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class HojaRuta extends Model {
 protected $table='hojas_ruta'; protected $fillable=['encuestador_id','creado_por','estado','fecha_programada','entregada_en','entregada_por']; protected $casts=['fecha_programada'=>'date','entregada_en'=>'datetime'];
 public function encuestador(): BelongsTo{return $this->belongsTo(User::class,'encuestador_id');}
 public function creador(): BelongsTo{return $this->belongsTo(User::class,'creado_por');}
 public function responsableEntrega(): BelongsTo
 {
     return $this->belongsTo(User::class, 'entregada_por');
 }

 public function solicitudes(): BelongsToMany{return $this->belongsToMany(Solicitud::class,'hoja_ruta_solicitud')->withPivot('orden')->withTimestamps()->orderBy('hoja_ruta_solicitud.orden');}
}
