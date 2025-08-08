<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuthLoginModel extends Model
{
    use HasFactory;
    protected $table = 'login_attempt';
    protected $fillable = [
      'user_id',
      'identifier',
      'user_agent',
      'ip_address',
      'is_successful',
    ];
}
