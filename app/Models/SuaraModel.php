<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuaraModel extends Model
{
  use HasFactory;

  protected $table = 'rc_suara';
  protected $guarded = ['id'];
  protected $primaryKey = 'id';
  protected $fillable = ['calon_id', 'saksi_id', 'kecamatan', 'kelurahan', 'tps', 'suara_sah', 'suara_tidak_sah', 'photo'];

  public function calon()
  {
    return $this->belongsTo(CalonModel::class, 'calon_id', 'id');
  }
}
