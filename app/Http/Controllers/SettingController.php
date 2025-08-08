<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

class SettingController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['title'] = 'Settings';
    return view('v_dashboard.settings.index', $this->data);
  }

  public function general_index()
  {
    $this->data['title'] = 'General';
    $general = Setting::where('key', 'general')->firstOrFail();
    $this->data['general'] = json_decode($general->value);
    return view('v_dashboard.settings.general', $this->data);
  }

  public function general_update(Request $request)
  {
    $validatedData = $request->validate([
      'title' => 'required|string|max:255',
      'title2' => 'required|string|max:255',
      'description' => 'required|string|max:255',
    ]);

    $general = Setting::where('key', 'general')->firstOrFail();
    $general->value = json_encode($validatedData);
    $general->save();

    return redirect()->route('dashboard.settings.general')->with('success', 'General settings updated successfully');
  }

  public function favicon_update(Request $request)
  {
    $validatedData = $request->validate([
      'icon' => 'required|image|mimes:jpeg,png,jpg|max:2048',
    ]);
    $this->favicon_resize($validatedData['icon'], 192, 192, 'favicon-192x192.png');
    $this->favicon_resize($validatedData['icon'], 16, 16, 'favicon-16x16.png');
    $this->favicon_resize($validatedData['icon'], 32, 32, 'favicon-32x32.png');
    return response()->json(['success' => 'Favicon updated successfully']);
  }

  private function favicon_resize($image, $width, $height, $name)
  {
    $image = Image::make($image);
    $image->orientate();

    $image->resize($width, $height, function ($constraint) {
      $constraint->aspectRatio();
    });

    $image->encode('png');
    // $image->save(public_path($name));

    // check folder exists
    if(file_exists(base_path('public_html'))){
      $image->save(base_path("public_html/$name"));
    }else{
      $image->save(public_path($name));
    }
  }
}
