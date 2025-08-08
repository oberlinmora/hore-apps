<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\IndikatorModel as Indikator;
use Illuminate\Http\Request;
use RealRashid\SweetAlert\Facades\Alert;

class IndikatorController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }

  public function index()
  {
    $this->data['title'] = 'Indikator';
    $this->data['indikators'] = Indikator::all();
    return view('v_dashboard.indikator', $this->data);
  }
  public function store(Request $request)
  {
    $validatedData =  $request->validate([
      'name'                => 'required|max:50|unique:indikator',
      'description'         => 'nullable|max:255',
      'hex_color'           => 'required'
    ], [
      'name.required'       => 'Nama tidak boleh kosong!',
      'name.max'            => 'Maksimal 50 karakter!',
      'name.unique'         => 'Indikator sudah ada!',
      'description.max'     => 'Maksimal 255 karakter!',
      'hex_color.required'  => 'Warna tidak boleh kosong!'
    ]);

    $indikator = Indikator::create($validatedData);
    Alert::success('Success', "Indikator ($indikator->name) berhasil ditambahkan!");
    return redirect()->route('dashboard.indikator.index')->with('success', "Indikator ($indikator->name) berhasil ditambahkan!");
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Indikator $indikator)
  {
    if ($indikator->indikator_id == 1) {
      Alert::error('Error', 'Indikator default tidak dapat diubah!');
      return redirect()->route('dashboard.indikator.index')->with('error', 'Indikator default tidak dapat diubah!');
    }

    $validatedData =  $request->validate([
      'name'                => "required|max:50|unique:indikator,name,$indikator->indikator_id,indikator_id",
      'description'         => 'nullable|max:255',
      'hex_color'           => 'required'
    ], [
      'name.required'       => 'Nama tidak boleh kosong!',
      'name.max'            => 'Maksimal 50 karakter!',
      'name.unique'         => 'Nama Indikator sudah ada!',
      'description.max'     => 'Maksimal 255 karakter!',
      'hex_color.required'  => 'Warna tidak boleh kosong!'
    ]);
    $indikator->update($validatedData);
    Alert::success('Success', "Indikator ($indikator->name) berhasil diubah!");
    return redirect()->route('dashboard.indikator.index')->with('success', "Indikator ($indikator->name) berhasil diubah!");
  }

  public function destroy(Indikator $indikator)
  {
    if ($indikator->indikator_id == 1) {
      Alert::error('Error', 'Indikator default tidak dapat dihapus!');
      return redirect()->route('dashboard.indikator.index')->with('error', 'Indikator default tidak dapat dihapus!');
    }

    if ($indikator->rekrutan->count() > 0) {
      Alert::error('Error', "Indikator ($indikator->name) tidak dapat dihapus karena masih memiliki rekrutan!");
      return redirect()->route('dashboard.indikator.index')->with('error', "Indikator ($indikator->name) tidak dapat dihapus karena masih memiliki rekrutan!");
    }

    $indikator->delete();
    Alert::success('Success', "Indikator ($indikator->name) berhasil dihapus!");
    return redirect()->route('dashboard.indikator.index')->with('success', "Indikator ($indikator->name) berhasil dihapus!");
  }
}
