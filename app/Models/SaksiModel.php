<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaksiModel extends Model
{
  use HasFactory;
  protected $table = 'data_saksi';
  protected $guarded = ['saksi_id'];
  protected $primaryKey = 'saksi_id';

  protected $fillable = ['dpt_id', 'kecamatan', 'kelurahan', 'tps', 'user_id'];

  public function dpt()
  {
    return $this->belongsTo(DPTModel::class, 'dpt_id', 'dpt_id');
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }
}
