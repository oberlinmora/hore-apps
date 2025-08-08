<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TSViewModel extends Model
{
  use HasFactory;
  protected $table = 'ts_view';

  public function getPhotoDPT()
  {
    return $this->photo ? asset('storage/img/dpt/' . $this->photo) : asset('storage/img/noimage.webp');
  }
}
