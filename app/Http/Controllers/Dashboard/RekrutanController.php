<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use RealRashid\SweetAlert\Facades\Alert;

use App\Models\DPTModel as DPT;
use App\Models\IndikatorModel;
use App\Models\RekrutanModel as Rekrutan;
use App\Models\RekrutanViewModel as RekrutanView;
use App\Models\TSViewModel as TSView;

class RekrutanController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index(Request $request)
  {
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['rekrutan'] = RekrutanView::orderBy('updated_at', 'desc');

    if ($request->has('kecamatan')) {
      if ($request->kecamatan !== 'ALL') {
        $this->data['rekrutan']->where('kecamatan', $request->kecamatan);
      }
      if ($request->has('kelurahan') && $request->kelurahan !== 'ALL') {
        $this->data['rekrutan']->where('kelurahan', $request->kelurahan);
      }
      if ($request->has('tps')) {
        $this->data['rekrutan']->where('tps', $request->tps);
      }
    }
    if ($request->filterBy && $request->q) {
      switch (intval($request->filterBy)) {
        case 1:
          $this->data['rekrutan']->where('nama', 'like', "%$request->q%");
          break;
        case 2:
          $this->data['rekrutan']->where('jk', $request->q);
          break;
        case 3:
          $this->data['rekrutan']->where('usia', $request->q);
          break;
        case 4:
          $this->data['rekrutan']->where('tps', $request->q);
          break;
        case 5:
          $this->data['rekrutan']->where('ts_id', $request->q);
          break;
      }
    } else {
      $this->data['rekrutan']->where('nama', 'like', '%' . $request->q . '%');
    }

    if (auth()->user()->hasRole('TS')) {
      $this->data['rekrutan']->where('ts_id', auth()->user()->ts->ts_id);
    }

    $this->data['rekrutan'] = $this->data['rekrutan']->paginate(50);
    $this->data['rekrutan']->appends([
      'q' => $request->q,
      'kecamatan' => $request->kecamatan,
      'kelurahan' => $request->kelurahan,
      'filterBy' => $request->filterBy
    ]);

    $this->data['title'] = 'Data Rekrutan';
    return view('v_dashboard.rekrutan.index', $this->data);
  }

  public function create(Request $request)
  {
    // Check if DPT already recruited
    if ($request->has('id')) {
      $data_dpt = RekrutanView::where('dpt_id', $request->id);
      if ($data_dpt->count() > 0) {
        $data_dpt = $data_dpt->first();
        Alert::error('Error', "$data_dpt->nama sudah direkrut oleh $data_dpt->ts_nama!");
        return redirect()->route('dashboard.rekrutan.index')->with('error', "$data_dpt->nama sudah direkrut oleh $data_dpt->ts_nama!");
      }
    }
    $this->data['title'] = 'Tambah Rekrutan';
    return view('v_dashboard.rekrutan.create', $this->data);
  }

  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'dpt_id'    => 'required|numeric|unique:data_rekrutan,dpt_id|exists:data_dpt,dpt_id',
      'nik'       => 'nullable|numeric|unique:data_dpt,nik|digits:16',
      'nkk'       => 'nullable|numeric|digits:16',
      'no_hp'     => 'nullable|starts_with:08|string|min:10|max:14',
      'alamat'    => 'nullable|string',
      'tgl_lahir' => 'nullable|date',
      'ts_id'     => 'required|numeric|exists:ts,ts_id',
      'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
    ], [
      'dpt_id.required'   => 'Field ini tidak boleh kosong!',
      'dpt_id.unique'     => 'Data ini sudah direkrut!',
      'nik.digits'        => 'NIK harus 16 digit!',
      'nik.unique'        => 'NIK sudah terdaftar!',
      'nkk.digits'        => 'NKK harus 16 digit!',
      'no_hp.starts_with' => 'Nomor HP harus diawali dengan 08!',
      'no_hp.min'         => 'Nomor HP minimal 11 digit!',
      'no_hp.max'         => 'Nomor HP maksimal 16 digit!',
      'tgl_lahir.date'    => 'Format tanggal lahir tidak valid!',
      'ts_id.required'    => 'Field TS tidak boleh kosong!',
      'ts_id.exists'      => 'TS tidak valid!',
      'photo.image'       => 'File harus berupa gambar!',
      'photo.mimes'       => 'Format gambar tidak valid!',
      'photo.max'         => 'Ukuran gambar maksimal 10MB'
    ]);

    $validatedData['indikator_id'] = 1;

    if (!auth()->user()->hasAnyRole(['ADMIN', 'SUPERADMIN'])) {
      $validatedData['ts_id'] = auth()->user()->ts->ts_id;
    }

    if ($request->file('photo')) {
      $validatedData['photo'] = $this->generatePhotoDPT($request->file('photo'), $validatedData['dpt_id']);
    }

    DPT::where('dpt_id', $validatedData['dpt_id'])->update([
      'nik'       => $validatedData['nik'],
      'nkk'       => $validatedData['nkk'],
      'no_hp'     => $validatedData['no_hp'],
      'alamat'    => $validatedData['alamat'],
      'tgl_lahir' => $validatedData['tgl_lahir'],
      'photo'     => $validatedData['photo'] ?? null,
    ]);
    $data_dpt = DPT::select('nama')->where('dpt_id', $validatedData['dpt_id'])->first();
    $data_ts = TSView::select('nama')->where('ts_id', $validatedData['ts_id'])->first();
    Rekrutan::create($validatedData);

    Alert::success('Success', "$data_dpt->nama berhasil ditambahkan ke Rekrutan $data_ts->nama!");
    session()->flash('success', "$data_dpt->nama berhasil ditambahkan ke Rekrutan $data_ts->nama!");
    return redirect()->route('dashboard.rekrutan.index');
  }

  public function edit(Rekrutan $rekrutan)
  {
    $this->data['rekrutan'] = RekrutanView::where('rekrutan_id', $rekrutan->rekrutan_id)->first();
    $this->data['indikator'] = IndikatorModel::all();
    $this->data['title'] = 'Edit Rekrutan';
    return view('v_dashboard.rekrutan.edit', $this->data);
  }

  public function update(Rekrutan $rekrutan, Request $request)
  {
    $validatedData = $request->validate([
      'nik'       => "nullable|numeric|digits:16|unique:data_dpt,nik,$rekrutan->dpt_id,dpt_id",
      'nkk'       => 'nullable|numeric|digits:16',
      'no_hp'     => 'nullable|starts_with:08|string|min:10|max:14',
      'alamat'    => 'nullable|string',
      'tgl_lahir' => 'nullable|date',
      'indikator_id' => auth()->user()->hasRole(['ADMIN', 'SUPERADMIN']) ? 'required|numeric|exists:indikator,indikator_id' : 'nullable|numeric|exists:indikator,indikator_id',
      'ts_id'     => 'required|numeric|exists:ts,ts_id',
      'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
    ], [
      'nik.digits'        => 'NIK harus 16 digit!',
      'nkk.digits'        => 'NKK harus 16 digit!',
      'no_hp.starts_with' => 'Nomor HP harus diawali dengan 08!',
      'no_hp.min'         => 'Nomor HP minimal 10 digit!',
      'no_hp.max'         => 'Nomor HP maksimal 14 digit!',
      'tgl_lahir.date'    => 'Format tanggal lahir tidak valid!',
      'indikator_id.required' => 'Field ini tidak boleh kosong!',
      'indikator_id.exists'   => 'Indikator tidak valid!',
      'ts_id.required'    => 'Field TS tidak boleh kosong!',
      'ts_id.exists'      => 'TS tidak valid!',
      'photo.image'       => 'File harus berupa gambar!',
      'photo.mimes'       => 'Format gambar tidak valid!',
      'photo.max'         => 'Ukuran gambar maksimal 10MB'
    ]);

    $updateDataDPT = [
      'nik'       => data_get($validatedData, 'nik', null),
      'nkk'       => data_get($validatedData, 'nkk', null),
      'no_hp'     => data_get($validatedData, 'no_hp', null),
      'alamat'    => data_get($validatedData, 'alamat', null),
      'tgl_lahir' => data_get($validatedData, 'tgl_lahir', null),
    ];

    if (!auth()->user()->hasAnyRole(['ADMIN', 'SUPERADMIN'])) {
      $validatedData['ts_id'] = auth()->user()->ts->ts_id;
    }

    if ($request->file('photo')) {
      if ($rekrutan->photo) {
        $this->deletePhotoDPT($rekrutan->photo);
      }
      $updateDataDPT['photo'] = $this->generatePhotoDPT($request->file('photo'), $rekrutan->dpt_id);
    }

    $rekrutan->update($validatedData);
    DPT::where('dpt_id', $rekrutan->dpt_id)->update($updateDataDPT);
    $rekrutan_data = RekrutanView::select('nama')->where('rekrutan_id', $rekrutan->rekrutan_id)->first()->nama;
    Alert::success('Success', "Rekrutan ($rekrutan_data) berhasil diubah!");
    session()->flash('success', "Rekrutan ($rekrutan_data) berhasil diubah!");
    return redirect()->route('dashboard.rekrutan.index');
  }

  public function destroy(Rekrutan $rekrutan)
  {
    $rekview = RekrutanView::where('rekrutan_id', $rekrutan->rekrutan_id)->first();
    $rekrutan->delete();
    Alert::success('Success', "$rekview->nama berhasil dihapus dari Rekrutan!");
    session()->flash('success', "$rekview->nama berhasil dihapus dari Rekrutan!");
    return redirect()->back();
  }
}
