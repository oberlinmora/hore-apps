<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalonModel extends Model
{
  use HasFactory;
  protected $table = 'rc_calon';
  protected $guarded = ['id'];
  protected $primaryKey = 'id';
  protected $fillable = ['id', 'nama', 'alias', 'photo'];
  public $incrementing = false;

  public function getPhoto()
  {
    return $this->photo ? asset('storage/img/calon/' . $this->photo) : asset('storage/img/calon/default.webp');
  }

  public function suara()
  {
    return $this->hasMany(SuaraModel::class, 'calon_id', 'id');
  }
}
