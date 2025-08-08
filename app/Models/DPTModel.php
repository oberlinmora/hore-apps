<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DPTModel extends Model
{
  use HasFactory;
  protected $table = 'data_dpt';
  protected $guarded = ['dpt_id'];
  protected $primaryKey = 'dpt_id';
  protected $fillable = ['nama', 'jk', 'usia', 'kecamatan', 'kelurahan', 'tps', 'nik', 'nkk', 'no_hp', 'alamat', 'photo', 'tgl_lahir', 'source'];

  public function rekrutan()
  {
    return $this->hasOne(RekrutanModel::class, 'dpt_id');
  }

  public function ts()
  {
    return $this->hasOne(TSModel::class, 'dpt_id');
  }

  public function saksi()
  {
    return $this->hasOne(SaksiModel::class, 'dpt_id');
  }

  public function getPhotoDPT()
  {
    return $this->photo ? asset('storage/img/dpt/' . $this->photo) : asset('storage/img/noimage.webp');
  }
}
