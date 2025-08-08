<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\DPTModel;

class RekrutanModel extends Model
{
  use HasFactory;
  protected $table = 'data_rekrutan';
  protected $primaryKey = 'rekrutan_id';
  protected $guarded = ['rekrutan_id'];
  protected $fillable = ['dpt_id', 'indikator_id', 'ts_id'];

  public function dpt()
  {
    return $this->belongsTo(DPTModel::class, 'dpt_id');
  }

  public function ts()
  {
    return $this->hasOne(TSModel::class, 'id');
  }

  public function getData()
  {
    return $this::select('data_rekrutan.*', 'dpt.nama AS dpt_nama', 'dpt.jk AS dpt_jk', 'dpt.usia AS dpt_usia', 'dpt.kecamatan AS dpt_kecamatan', 'dpt.kelurahan AS dpt_kelurahan', 'dpt.tps AS dpt_tps', 'dpt_ts.nama AS ts_nama', 'ts_jalur.nama AS ts_jalur')
      ->leftjoin('data_dpt AS dpt', 'data_rekrutan.dpt_id', '=', 'dpt.dpt_id')
      ->leftjoin('ts', 'data_rekrutan.ts_id', '=', 'ts.ts_id')
      ->leftjoin('data_dpt AS dpt_ts', 'ts.dpt_id', '=', 'dpt_ts.dpt_id')
      ->leftjoin('ts_jalur', 'ts.ts_jalur_id', '=', 'ts_jalur.ts_jalur_id');
  }
}
