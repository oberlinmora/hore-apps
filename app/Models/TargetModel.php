<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TargetModel extends Model
{
  use HasFactory;
  protected $table = 'data_target';
  protected $fillable = ['kecamatan', 'kelurahan', 'target', 'tps'];
  protected $dates = ['created_at', 'updated_at'];
}
