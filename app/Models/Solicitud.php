<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class Solicitud extends Model {
 protected $fillable=['nombres','apellidos','barrio','comuna_corregimiento','celular','direccion','punto_atencion','latitud','longitud','user_id'];
 public function hojasRuta(): BelongsToMany { return $this->belongsToMany(HojaRuta::class,'hoja_ruta_solicitud')->withPivot('orden')->withTimestamps(); }
 public function usuario(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
}
