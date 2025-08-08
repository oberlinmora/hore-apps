<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RekrutanViewModel extends Model
{
  use HasFactory;

  protected $table = 'rekrutan_view';
  protected $dates = ['tgl_lahir'];

  public function getPhotoDPT()
  {
    return $this->photo ? asset('storage/img/dpt/' . $this->photo) : asset('storage/img/noimage.webp');
  }
}
