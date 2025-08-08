<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\CalonModel;
use App\Models\SaksiModel as Saksi;
use App\Models\SaksiViewModel as SaksiView;
use App\Models\DPTModel as DPT;
use App\Models\SuaraModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RealRashid\SweetAlert\Facades\Alert;

class SaksiController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index(Request $request)
  {
    $this->data['countSaksi'] = Saksi::count();
    $this->data['countTargetSaksi'] = DPT::select(DB::raw('COUNT(DISTINCT kecamatan,kelurahan,tps) as total'))->first()->total;

    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['saksi'] = SaksiView::select("*");

    if ($request->kecamatan) {
      $this->data['saksi']->where('kecamatan', $request->kecamatan);
    } else {
      $this->data['saksi']->where('kecamatan', $this->data['kecamatan']->first()->kecamatan);
    }

    if ($request->kelurahan && $request->kelurahan !== 'ALL') {
      $this->data['saksi']->where('kelurahan', $request->kelurahan);
    }
    $this->data['saksi'] = $this->data['saksi']->get();

    $this->data['title'] = 'Saksi';
    return view('v_dashboard.saksi.index', $this->data);
  }

  public function create()
  {
    $this->data['title'] = 'Tambah Saksi';
    return view('v_dashboard.saksi.create', $this->data);
  }
  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'dpt_id'    => "required|numeric|exists:data_dpt,dpt_id|unique:data_saksi,dpt_id",
      'kecamatan' => 'required|exists:data_dpt,kecamatan',
      'kelurahan' => 'required|exists:data_dpt,kelurahan',
      'tps'       => 'required|exists:data_dpt,tps|numeric|min:1',
      'no_hp'     => 'required|starts_with:08|string|min:10|max:14',
      'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
      'alamat'    => 'nullable|string',
      'username'  => 'required|string|unique:users,username',
    ], [
      'dpt_id.unique'     => 'Sudah terdaftar sebagai saksi.',
      'dpt_id.required'   => 'DPT tidak boleh kosong.',
      'dpt_id.exists'     => 'Data DPT tidak ditemukan.',
      'kecamatan.exists'  => 'Data kecamatan tidak ditemukan.',
      'kelurahan.exists'  => 'Data kelurahan tidak ditemukan.',
      'tps.numeric'       => 'Data TPS harus berupa angka.',
      'tps.min'           => 'Data TPS harus >= 0.',
      'no_hp.starts_with' => 'Data no hp harus diawali dengan 08.',
      'no_hp.min'         => 'Data no hp minimal 10 karakter.',
      'no_hp.max'         => 'Data no hp maksimal 14 karakter.',
      'photo.image'       => 'File harus berupa gambar!',
      'photo.mimes'       => 'Format gambar tidak valid!',
      'photo.max'         => 'Ukuran gambar maksimal 10MB'
    ]);

    // Save photo if exists
    if ($request->file('photo')) {
      $validatedData['photo'] = self::generatePhotoDPT($request->file('photo'), $validatedData['dpt_id']);
    }

    // Update DPT data and return DPT data
    $dpt = DPT::where('dpt_id', $validatedData['dpt_id'])->firstOrFail();
    $dpt->update([
      'alamat' => $validatedData['alamat'],
      'no_hp' => $validatedData['no_hp'],
      'photo' => $validatedData['photo'] ?? $dpt->photo,
    ]);

    // Create new user for saksi
    $new_user =  User::create([
      'name'     => $dpt->nama,
      'username' => 's' . $validatedData['username'],
      'email'    => 's' . $validatedData['username'] . '@rcaleg.app',
      'password' => bcrypt('12345678'),
    ])->assignRole('SAKSI');

    $validatedData['user_id'] = $new_user->id;
    Saksi::create($validatedData);

    Alert::success('Success', "Saksi ($dpt->nama) berhasil ditambahkan.");
    return redirect()->route('dashboard.saksi.index')->with('success', "Saksi ($dpt->nama) berhasil ditambahkan.");
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Saksi $saksi)
  {
    $this->data['dpt'] = DPT::where('dpt_id', $saksi->dpt_id)->first();
    $this->data['saksi'] = SaksiView::where('saksi_id', $saksi->saksi_id)->first();
    $this->data['title'] = 'Edit Saksi';
    return view('v_dashboard.saksi.edit', $this->data);
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Saksi $saksi)
  {
    $saksi_data = DPT::where('dpt_id', $saksi->dpt_id)->first();
    $validatedData = $request->validate([
      'tps'       => 'required|exists:data_dpt,tps|numeric|min:1',
      'no_hp'     => "required|unique:data_dpt,no_hp,$saksi_data->no_hp,no_hp|starts_with:08|string|min:10|max:14",
      'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
      'alamat'    => 'nullable|string',
    ], [
      'tps.numeric'       => 'Data TPS harus berupa angka.',
      'tps.min'           => 'Data TPS harus >= 0.',
      'tps.exists'        => 'TPS tidak valid.',
      'no_hp.starts_with' => 'Data no hp harus diawali dengan 08.',
      'no_hp.min'         => 'Data no hp minimal 10 karakter.',
      'no_hp.max'         => 'Data no hp maksimal 14 karakter.',
      'no_hp.unique'      => 'Data no hp sudah terdaftar.',
      'photo.image'       => 'File harus berupa gambar!',
      'photo.mimes'       => 'Format gambar tidak valid!',
      'photo.max'         => 'Ukuran gambar maksimal 10MB'
    ]);

    $newDataDPT = [];
    if ($request->file('photo')) {
      $validatedData['photo'] = $this->generatePhotoDPT($request->file('photo'), $saksi->dpt_id);
      $newDataDPT['photo'] = $validatedData['photo'];
    }
    $newDataDPT['alamat'] = $validatedData['alamat'] ?? null;
    $newDataDPT['no_hp'] = $validatedData['no_hp'] ?? null;

    $dpt_data = DPT::where('dpt_id', $saksi->dpt_id)->update($newDataDPT);
    $dpt_data = DPT::where('dpt_id', $saksi->dpt_id)->first();

    User::where('saksi_id', $saksi->saksi_id)->update([
      'username' => $dpt_data->no_hp,
      'email'    => $dpt_data->no_hp . '@rcaleg.app',
    ]);
    $saksi->update($validatedData);
    Alert::success('Success', "Saksi ($dpt_data->nama) berhasil diubah.");
    return redirect()->route('dashboard.saksi.index')->with('success', "Saksi ($dpt_data->nama) berhasil diubah.");
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Saksi $saksi)
  {
    $saksi_data = DPT::where('dpt_id', $saksi->dpt_id)->first();
    $saksi->delete();

    User::where('saksi_id', $saksi->saksi_id)->delete();

    Alert::success('Success', "Saksi ($saksi_data->nama) berhasil dihapus.");
    return redirect()->route('dashboard.saksi.index')->with('success', "Saksi ($saksi_data->nama) berhasil dihapus.");
  }

  public function saksi_input_index()
  {
    $this->data['title'] = 'Input Saksi';
    $this->data['saksi'] = Saksi::where('user_id', auth()->user()->id)->firstOrFail();
    $this->data['calons'] = CalonModel::all();
    $this->data['suara'] = SuaraModel::where([
      'kecamatan' => $this->data['saksi']->kecamatan,
      'kelurahan' => $this->data['saksi']->kelurahan,
      'tps' => $this->data['saksi']->tps,
    ])->get()->keyBy('calon_id');
    return view('v_dashboard.saksi.input', $this->data);
  }

  public function saksi_input_store(Request $request)
  {
    $calons_id = CalonModel::select('id')->pluck('id')->implode(',');
    $validatedData = $request->validate([
      'rc.*' => 'required|array',
      'rc.*.calon_id' => "required|numeric|in:$calons_id",
      'rc.*.suara_sah' => 'required|numeric|min:0',
      'rc.*.suara_tidak_sah' => 'required|numeric|min:0',
      'kecamatan' => 'required',
      'kelurahan' => 'required',
      'tps' => 'required|numeric',
      'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
    ]);
    $validatedData['saksi_id'] = auth()->user()->saksi->saksi_id;

    // Old data
    $oldData = SuaraModel::where(['kecamatan' => $validatedData['kecamatan'], 'kelurahan' => $validatedData['kelurahan'], 'tps' => $validatedData['tps']])->get()->first();

    // Delete old data
    $suara = SuaraModel::where(['kecamatan' => $validatedData['kecamatan'], 'kelurahan' => $validatedData['kelurahan'], 'tps' => $validatedData['tps']]);
    if ($suara->count() > 0) {
      $suara->delete();
    }

    // Generate photo if exists
    if ($request->file('photo')) {
      // Delete old photo
      if ($oldData) {
        if ($oldData->photo) self::deletePhotoForm($oldData->photo);
      };
      // Generate new photo
      $filename = $validatedData['kecamatan'] . '-' . $validatedData['kelurahan'] . '-' . $validatedData['tps'] . '-' . $validatedData['saksi_id'] . '-' . Uuid::uuid7();
      $validatedData['photo'] = self::generatePhotoForm($request->file('photo'), $filename);
    } else {
      // Use old photo
      if ($oldData) {
        if ($oldData->photo) $validatedData['photo'] = $oldData->photo;
      }
    }

    // Insert new data
    foreach ($validatedData['rc'] as $data) {
      SuaraModel::create([
        'saksi_id' => $validatedData['saksi_id'],
        'calon_id' => $data['calon_id'],
        'kecamatan' => $validatedData['kecamatan'],
        'kelurahan' => $validatedData['kelurahan'],
        'tps' => $validatedData['tps'],
        'suara_sah' => $data['suara_sah'],
        'suara_tidak_sah' => $data['suara_tidak_sah'],
        'photo' => $validatedData['photo'] ?? null,
      ]);
    }

    Alert::success('Success', "Data suara berhasil ditambahkan.");
    return redirect()->route('dashboard.saksi-input.index')->with('success', "Data suara berhasil ditambahkan.");
  }
}
