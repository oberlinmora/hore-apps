<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\CalonModel;
use App\Models\SuaraModel;
use App\Models\DPTModel as DPT;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Ramsey\Uuid\Uuid;
use RealRashid\SweetAlert\Facades\Alert;

class SuaraController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index(Request $request)
  {
    $validated = $request->validate([
      'kecamatan' => 'nullable|string',
      'kelurahan' => 'nullable|string',
      'calon' => "nullable|integer"
    ]);
    $this->data['countSuara'] = SuaraModel::count();
    $this->data['countTargetSuara'] = DPT::select('kecamatan', 'kelurahan', 'tps')->distinct()->count();
    $this->data['suara'] = SuaraModel::with('calon');

    if ($request->has('kecamatan') && $request->kecamatan !== 'ALL') {
      $this->data['suara']->where('kecamatan', $validated['kecamatan']);
    }

    if ($request->has('kelurahan') && $request->kelurahan !== 'ALL') {
      $this->data['suara']->where('kelurahan', $validated['kelurahan']);
    }

    if ($request->has('calon') && $request->calon !== '0') {
      $this->data['suara']->where('calon_id', $validated['calon']);
    }

    $this->data['suara'] = $this->data['suara']
      ->orderBy('kecamatan')
      ->orderBy('kelurahan')
      ->orderBy('tps')
      ->get();


    $this->data['calons'] = CalonModel::all();
    $this->data['title'] = 'Data Suara';
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    return view('v_dashboard.suara.index', $this->data);
  }

  public function create(Request $request)
  {
    $validated = $request->validate([
      'kecamatan' => 'nullable|string',
      'kelurahan' => 'nullable|string',
      'tps' => 'nullable|integer',
    ]);

    $this->data['title'] = 'Tambah Suara';
    $this->data['calons'] = CalonModel::all();

    if ($request->kecamatan && $request->kelurahan && $request->tps) {
      $this->data['suara'] = SuaraModel::where([
        'kecamatan' => $validated['kecamatan'],
        'kelurahan' => $validated['kelurahan'],
        'tps' => $validated['tps'],
      ])->get()->keyBy('calon_id');
    }

    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    return view('v_dashboard.suara.create', $this->data);
  }

  public function store(Request $request)
  {
    $calons_id = CalonModel::select('id')->pluck('id')->implode(',');
    $validatedData = $request->validate([
      'rc.*'                  => 'required|array',
      'rc.*.calon_id'         => "required|numeric|in:$calons_id",
      'rc.*.suara_sah'        => 'required|numeric|min:0',
      'rc.*.suara_tidak_sah'  => 'required|numeric|min:0',
      'kecamatan'             => 'required',
      'kelurahan'             => 'required',
      'tps'                   => 'required|numeric',
      'photo'                 => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
    ]);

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
      $filename = $validatedData['kecamatan'] . '-' . $validatedData['kelurahan'] . '-' . $validatedData['tps'] . '-' . 'MANUAL' . '-' . Uuid::uuid7();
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
    return redirect()
      ->route('dashboard.rc.suara.index', [
        'calon' => 'ALL',
        'kecamatan' => $validatedData['kecamatan'],
        'kelurahan' => $validatedData['kelurahan'],
      ])
      ->with('success', "Data suara berhasil ditambahkan.");
  }

  public function grafik_suara(Request $request)
  {
    $this->data['title'] = 'Grafik Suara';
    $this->data['calons'] = CalonModel::orderBy('id')->get();
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    return view('v_dashboard.suara.grafik', $this->data);
  }

  public function grafik_suara_ajax(Request $request)
  {
    $tps = DB::table(DB::raw('DUAL')) // Use DUAL or any table as a placeholder
      ->selectRaw('
      (SELECT COUNT(DISTINCT kecamatan, kelurahan, tps) FROM data_dpt) as total_tps,
      (SELECT COUNT(DISTINCT kecamatan, kelurahan, tps) FROM rc_suara) as rc_tps
      ')->first();

    $suara = SuaraModel::select('c.nama as calon_nama', 'c.alias as calon_alias', DB::raw('SUM(suara_sah) as suara_sah'), DB::raw('SUM(suara_tidak_sah) as suara_tidak_sah'))
      ->join('rc_calon as c', 'rc_suara.calon_id', '=', 'c.id')
      ->orderBy('calon_id')
      ->groupBy('calon_id')
      ->get()
      ->toArray();

    return response()->json([
      'tps' => $tps,
      'suara' => $suara
    ]);
  }

  public function laporan_suara(Request $request)
  {
    if ($request->has('kec')) {
      $validator = Validator::make($request->all(), ['kec' => 'string|exists:data_dpt,kecamatan']);
      if ($validator->fails()) return redirect()->route('dashboard.rc.suara.laporan')->with('error', 'Kecamatan tidak ditemukan');
      $this->data['calons'] = CalonModel::all();
      $this->data['kecamatan'] = $request->kec;
      $this->data['title'] = "Laporan Rekrutan Kecamatan $request->kec";
      $this->data['suara'] = SuaraModel::where('kecamatan', $request->kec)
        ->orderBy('kelurahan')
        ->orderBy('tps')
        ->get()
        ->groupBy('kelurahan')
        ->map(fn($item) => $item->groupBy('tps'))
        ->map(fn($item) => $item->map(fn($item) => $item->groupBy('calon_id')))
        ->toArray();

      if (count($this->data['suara']) == 0) {
        return redirect()->route('dashboard.rc.suara.laporan')->with('error', 'Data suara tidak ditemukan');
      }

      return view('v_dashboard.suara.laporan', $this->data);
    }
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan Kecamatan';
    return view('v_dashboard.suara.laporan-index', $this->data);
  }
}
