<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoucherItem extends Model
{
  use HasFactory;

  protected $table = 'voucher_items';

  protected $fillable = [
    'voucher_id',
    'rekrutan_id',
    'created_by'
  ];

  public function rekrutan()
  {
    return $this->belongsTo(RekrutanViewModel::class, 'rekrutan_id', 'rekrutan_id');
  }

  public function voucher()
  {
    return $this->belongsTo(Voucher::class, 'voucher_id', 'id');
  }

  public function user()
  {
    return $this->belongsTo(User::class, 'created_by', 'id');
  }
}
