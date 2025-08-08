<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoucherView extends Model
{
  use HasFactory;
  protected $table = 'voucher_view';

  protected $dates = [
    'created_at',
    'claimed_at',
  ];

  protected $casts = [
    'created_at' => 'datetime',
    'claimed_at' => 'datetime',
  ];
}
