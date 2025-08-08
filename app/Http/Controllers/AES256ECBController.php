<?php

namespace App\Http\Controllers;

class AES256ECBController extends Controller
{
  private const AES_KEY = "rndio_is_here_";
  private const AES_METHOD = 'aes-256-ecb';
  public static function encrypt($message, $key = self::AES_KEY, $base64 = true)
  {
    $encrypted = openssl_encrypt($message, self::AES_METHOD, $key, OPENSSL_RAW_DATA);
    return $base64 ? base64_encode($encrypted) : $encrypted;
  }

  public static function decrypt($message, $key = self::AES_KEY, $base64 = true)
  {
    if ($base64) {
      $message = base64_decode($message);
    }
    return openssl_decrypt($message, self::AES_METHOD, $key, OPENSSL_RAW_DATA);
  }
}
