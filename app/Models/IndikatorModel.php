<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IndikatorModel extends Model
{
  use HasFactory;
  protected $table = 'indikator';
  protected $guarded = ['indikator_id'];
  protected $primaryKey = 'indikator_id';
  protected $fillable = ['name', 'description', 'hex_color'];

  public function rekrutan()
  {
    return $this->hasMany(RekrutanModel::class, 'indikator_id', 'indikator_id');
  }
}
