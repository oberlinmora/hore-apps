<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

use App\Models\RekrutanModel as Rekrutan;
use App\Models\DPTModel as DPT;

class GrafikController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }


  // Rekrutan Berdasarkan Kecamatan
  public function rekberkec()
  {
    $data = Rekrutan::select(DB::raw('COUNT(data_rekrutan.rekrutan_id) AS total, dp.kecamatan'))
      ->rightJoin('data_dpt AS dp', 'data_rekrutan.dpt_id', '=', 'dp.dpt_id')
      ->groupBy('dp.kecamatan')
      ->get();

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['kecamatan' => $d->kecamatan, 'jumlah' => $d->total];
    }

    $this->data['title'] = 'Grafik Rekrutan Berdasarkan Kecamatan';
    return view('v_dashboard.grafik.rekberkec', $this->data);
  }

  // Rekrutan Berdasarkan Desa/Kelurahan
  public function rekberkel(Request $request)
  {
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $kecamatan = $request->kec ?: $this->data['kecamatan']->first()->kecamatan;

    $data = Rekrutan::select(DB::raw("d.kelurahan, COUNT(data_rekrutan.rekrutan_id) AS total"))
      ->rightJoin('data_dpt AS d', 'data_rekrutan.dpt_id', '=', 'd.dpt_id')
      ->where('d.kecamatan', $kecamatan)
      ->groupBy('d.kelurahan')
      ->get();

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['kelurahan' => $d->kelurahan, 'jumlah' => $d->total];
    }
    $this->data['title'] = 'Grafik Rekrutan Berdasarkan Kelurahan di ' . ucfirst($kecamatan) . '';
    return view('v_dashboard.grafik.rekberkel', $this->data);
  }

  // Rekrutan Berdasarkan TPS
  public function rekbertps(Request $request)
  {
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['kelurahan'] = DPT::select('kelurahan')->where('kecamatan', '=', $this->data['kecamatan']->first()->kecamatan)->distinct()->get();

    $kecamatan = $request->kec ?: $this->data['kecamatan']->first()->kecamatan;
    $kelurahan = $request->kel ?: DPT::select('kelurahan')->where('kecamatan', '=', $kecamatan)->distinct()->get()->first()->kelurahan;

    $data = Rekrutan::select(DB::raw("d.tps AS tps ,COUNT(data_rekrutan.rekrutan_id) AS total"))
      ->rightJoin('data_dpt AS d', 'data_rekrutan.dpt_id', '=', 'd.dpt_id')
      ->where('d.kecamatan', $kecamatan)
      ->where('d.kelurahan', $kelurahan)
      ->groupBy('d.tps')
      ->orderBy('d.tps')
      ->get();

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['tps' => $d->tps, 'count' => $d->total];
    }
    $this->data['title'] = 'Grafik Rekrutan Berdasarkan TPS';
    return view('v_dashboard.grafik.rekbertps', $this->data);
  }

  // Rekrutan Berdasarkan Jenis Kelamin
  public function rekberjk()
  {
    $data = Rekrutan::select(DB::raw("dp.kecamatan, COUNT(CASE WHEN data_rekrutan.rekrutan_id IS NOT NULL AND jk = 'L' THEN 1 END) AS total_male, COUNT(CASE WHEN data_rekrutan.rekrutan_id IS NOT NULL AND jk = 'P' THEN 1 END) AS total_female"))
      ->rightJoin('data_dpt AS dp', 'dp.dpt_id', '=', 'data_rekrutan.dpt_id')
      ->groupBy('dp.kecamatan')
      ->get();

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['kecamatan' => $d->kecamatan, 'male' => $d->total_male, 'female' => $d->total_female];
    }
    $this->data['title'] = 'Grafik Rekrutan Berdasarkan Jenis Kelamin';
    return view('v_dashboard.grafik.rekberjk', $this->data);
  }

  // Rekrutan Berdasarkan Tim Sukses
  public function rekberjts()
  {
    $data = Rekrutan::select(DB::raw("tsj.nama, COUNT(*) AS total"))
      ->join('ts', 'data_rekrutan.ts_id', '=', 'ts.ts_id')
      ->join('ts_jalur AS tsj', 'ts.ts_jalur_id', '=', 'tsj.ts_jalur_id')
      ->groupBy('tsj.nama')
      ->get();

      if ($data->isEmpty()) {
        return redirect()->route('dashboard')->with('error', 'Data tidak ditemukan');
      }

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['jalur' => $d->nama, 'jumlah' => $d->total];
    }
    $this->data['title'] = 'Grafik Rekrutan Berdasarkan Tim Sukses';
    return view('v_dashboard.grafik.rekberjts', $this->data);
  }
}
