<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use App\Models\Setting;


class Controller extends BaseController
{
  use AuthorizesRequests, ValidatesRequests;

  protected $data = [];

  public function __construct()
  {
    $setting = Setting::all()->keyBy('key')->toArray();
    $this->data['settings'] = array_map(fn ($setting) => json_decode($setting['value'], true), $setting);
  }
  const DPT_IMAGE_PATH = 'img/dpt/';
  const CALON_IMAGE_PATH = 'img/calon/';
  const FORM_IMAGE_PATH = 'img/c1/';

  public function getPhotoDPT($filename, $image_path = self::DPT_IMAGE_PATH)
  {
    return asset("storage/{$image_path}{$filename}");
  }

  public function generatePhotoDPT($file, $filename, $image_path = self::DPT_IMAGE_PATH)
  {
    // Image
    $image = Image::make($file);

    // Fix orientation based on EXIF data
    $image->orientate();

    if ($image->width() > 1200) {
      $image->resize(1200, null, fn ($c) => $c->aspectRatio());
    }
    if ($image->height() > 1200) {
      $image->resize(null, 1200, fn ($c) => $c->aspectRatio());
    }
    $image->encode('webp', 80);
    $imageName = $filename . '.' . explode('/', $image->mime)[1];
    Storage::disk('public')->put($image_path . $imageName, (string) $image);

    return $imageName;
  }

  public function deletePhotoDPT($filename, $image_path = self::DPT_IMAGE_PATH)
  {
    Storage::disk('public')->delete($image_path . $filename);
  }

  public function generatePhotoCalon($file, $filename, $image_path = self::CALON_IMAGE_PATH)
  {
    // Image
    $image = Image::make($file);

    // Fix orientation based on EXIF data
    $image->orientate();

    if ($image->width() > 800) {
      $image->resize(800, null, fn ($c) => $c->aspectRatio());
    }
    if ($image->height() > 800) {
      $image->resize(null, 800, fn ($c) => $c->aspectRatio());
    }
    $image->encode('webp', 80);
    $imageName = $filename . '.' . explode('/', $image->mime)[1];
    Storage::disk('public')->put($image_path . $imageName, (string) $image);

    return $imageName;
  }

  public function deletePhotoCalon($filename, $image_path = self::CALON_IMAGE_PATH)
  {
    Storage::disk('public')->delete($image_path . $filename);
  }

  public function generatePhotoForm($file, $filename, $image_path = self::FORM_IMAGE_PATH)
  {
    // Image
    $image = Image::make($file);

    // Fix orientation based on EXIF data
    $image->orientate();

    $image->encode('webp', 80);
    $imageName = $filename . '.' . 'webp';
    Storage::disk('public')->put($image_path . $imageName, (string) $image);

    return $imageName;
  }

  public function deletePhotoForm($filename, $image_path = self::FORM_IMAGE_PATH)
  {
    Storage::disk('public')->delete($image_path . $filename);
  }
}
