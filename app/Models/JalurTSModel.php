<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JalurTSModel extends Model
{
    use HasFactory;
    protected $table = 'ts_jalur';
    protected $fillable = ['nama'];

    protected $primaryKey = 'ts_jalur_id';

    public function ts(){
      return $this->hasMany(TSModel::class, 'ts_jalur_id', 'ts_jalur_id');
    }

}
