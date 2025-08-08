<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
  use HasFactory;
  protected $table = 'data_vouchers';
  protected $fillable = [
    'code',
    'name',
    'description',
  ];

  public function getDetailVoucher(string $code)
  {
    return $this->where('code', $code)->first();
  }
}
