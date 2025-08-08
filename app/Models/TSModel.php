<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TSModel extends Model
{
  use HasFactory;
  protected $table = 'ts';
  protected $guarded = ['ts_id'];
  protected $primaryKey = 'ts_id';
  protected $fillable = ['dpt_id', 'ts_jalur_id', 'user_id'];

  public function dpt()
  {
    return $this->belongsTo(DPTModel::class, 'dpt_id', 'dpt_id');
  }

  public function jalur()
  {
    return $this->belongsTo(JalurTSModel::class, 'ts_jalur_id', 'ts_jalur_id');
  }

  public function rekrutan()
  {
    return $this->hasMany(RekrutanModel::class, 'ts_id', 'ts_id');
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }
}
