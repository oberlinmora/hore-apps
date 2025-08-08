<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

use App\Models\CalonModel as Calon;
use RealRashid\SweetAlert\Facades\Alert;

class CalonController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['calons'] = Calon::all();
    $this->data['title'] = 'Calon';
    return view('v_dashboard.calon', $this->data);
  }

  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'id' => 'required|numeric|min:1|unique:rc_calon,id',
      'nama' => 'required',
      'alias' => 'required',
      'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    ], [
      'id.unique' => 'Nomor sudah digunakan',
      'id.min' => 'Nomor harus lebih besar dari 0',
      'photo.max' => 'Ukuran foto maksimal 2MB',
    ]);

    if ($request->hasFile('photo')) {
      $validatedData['photo'] = self::generatePhotoCalon($request->file('photo'), $validatedData['id']);
    }

    Calon::create($validatedData);
    Alert::success('Berhasil', "Calon ({$validatedData['nama']}) berhasil ditambahkan");
    return redirect()->route('dashboard.rc.calon.index')->with('success', "Calon ({$validatedData['nama']}) berhasil ditambahkan");
  }
  public function update(Request $request, Calon $calon)
  {
    $updatedData = $request->validate([
      'nama' => 'required',
      'alias' => 'required',
      'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    ]);

    if ($request->hasFile('photo')) {
      if ($calon->photo) {
        self::deletePhotoCalon($calon->photo);
      }
      $updatedData['photo'] = self::generatePhotoCalon($request->file('photo'), $calon->id);
    }

    $calon->update($updatedData);
    Alert::success('Berhasil', "Data Calon ($calon->nama) berhasil diubah");
    return redirect()->route('dashboard.rc.calon.index')->with('success', "Data Calon ($calon->nama) berhasil diubah");
  }

  public function destroy(Calon $calon)
  {
    if ($calon->photo) {
      self::deletePhotoCalon($calon->photo);
    }
    $calon->delete();
    Alert::success('Berhasil', "Data Calon ($calon->nama) berhasil dihapus");
    return redirect()->route('dashboard.rc.calon.index')->with('success', "Data Calon ($calon->nama) berhasil dihapus");
  }
}
