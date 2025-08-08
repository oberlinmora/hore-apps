<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use App\Models\DPTModel as DPT;
use App\Models\RekrutanViewModel as RekrutanVM;
use App\Models\TSViewModel as TSVM;
use App\Models\JalurTSModel as JalurTS;
use App\Models\TargetViewModel as TargetView;

use Illuminate\Support\Facades\Validator;


class LaporanController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }

  // Laporan Rekrutan Berdasarkan TS
  public function rekberts(Request $r)
  {
    if ($r->has('id')) {
      $validator = Validator::make($r->all(), ['id' => 'int|exists:ts,ts_id']);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'TS tidak ditemukan');

      $this->data['ts'] = TSVM::where('ts_id', $r->id)->first();
      $this->data['title'] = 'Laporan Rekrutan TS ' . $this->data['ts']->nama;
      $this->data['rekrutan'] = RekrutanVM::where('ts_id', $r->id)->get();
      return view('v_dashboard.laporan.rekberts', $this->data);
    }
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan TS';
    return view('v_dashboard.laporan.rekbertsi', $this->data);
  }

  // Laporan Rekrutan Berdasarkan Jalur TS
  public function rekberjts(Request $r)
  {
    if ($r->has('id')) {
      $validator = Validator::make($r->all(), ['id' => 'int|exists:ts_jalur,ts_jalur_id']);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'Jalur TS tidak ditemukan');
      $this->data['jalurts'] = JalurTS::where('ts_jalur_id', $r->id)->first();
      $this->data['title'] = 'Laporan Rekrutan Jalur TS ' . $this->data['jalurts']->ts_jalur;
      $this->data['rekrutan'] = RekrutanVM::where('ts_jalur_id', $r->id)
        ->orderBy('ts_nama', 'asc')
        ->orderBy('kecamatan', 'asc')
        ->orderBy('kelurahan', 'asc')
        ->orderBy('nama', 'asc')
        ->orderBy('tps', 'asc')
        ->get();
      return view('v_dashboard.laporan.rekberjts', $this->data);
    }
    $this->data['jalurts'] = JalurTS::orderBy('nama', 'asc')->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan Jalur TS';
    return view('v_dashboard.laporan.rekberjtsi', $this->data);
  }

  // Laporan Rekrutan Berdasarkan Kecamatan
  public function rekberkec(Request $r)
  {
    if ($r->has('kec')) {
      $validator = Validator::make($r->all(), ['kec' => 'string|exists:data_dpt,kecamatan']);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'Kecamatan tidak ditemukan');
      $this->data['kecamatan'] = $r->kec;
      $this->data['title'] = 'Laporan Rekrutan Kecamatan ' . $this->data['kecamatan'];
      $this->data['rekrutan'] = RekrutanVM::where('kecamatan', $r->kec)
        ->orderBy('ts_nama', 'asc')
        ->orderBy('kelurahan', 'asc')
        ->orderBy('nama', 'asc')
        ->orderBy('tps', 'asc')
        ->get();
      return view('v_dashboard.laporan.rekberkec', $this->data);
    }
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan Kecamatan';
    return view('v_dashboard.laporan.rekberkeci', $this->data);
  }

  // Laporan Rekrutan Berdasarkan Kelurahan
  public function rekberkel(Request $r)
  {
    if ($r->has('kec') && $r->has('kel')) {
      $validator = Validator::make($r->all(), ['kec' => 'string|exists:data_dpt,kecamatan', 'kel' => 'string|exists:data_dpt,kelurahan']);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'Data tidak ditemukan');
      $this->data['kecamatan'] = $r->kec;
      $this->data['kelurahan'] = $r->kel;
      $this->data['title'] = 'Laporan Rekrutan Kecamatan ' . $this->data['kecamatan'];
      $this->data['rekrutan'] = RekrutanVM::where('kecamatan', $r->kec)
        ->where('kelurahan', $r->kel)
        ->orderBy('ts_nama', 'asc')
        ->orderBy('nama', 'asc')
        ->orderBy('tps', 'asc')
        ->get();
      return view('v_dashboard.laporan.rekberkel', $this->data);
    }
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan Kelurahan';
    return view('v_dashboard.laporan.rekberkeli', $this->data);
  }

  // Laporan Rekrutan Berdasarkan TPS
  public function rekbertps(Request $r)
  {
    if ($r->has('kec') && $r->has('kel') && $r->has('tps')) {
      $validator = Validator::make($r->all(), [
        'kec' => 'string|exists:data_dpt,kecamatan',
        'kel' => 'string|exists:data_dpt,kelurahan',
        'tps' => 'string|exists:data_dpt,tps'
      ]);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'Data tidak ditemukan');
      $this->data['kecamatan'] = $r->kec;
      $this->data['kelurahan'] = $r->kel;
      $this->data['tps'] = $r->tps;
      $this->data['title'] = 'Laporan Rekrutan Kecamatan ' . $this->data['kecamatan'];
      $this->data['rekrutan'] = RekrutanVM::where('kecamatan', $r->kec)
        ->where('kelurahan', $r->kel)
        ->where('tps', $r->tps)
        ->orderBy('ts_nama', 'asc')
        ->orderBy('nama', 'asc')
        ->get();
      return view('v_dashboard.laporan.rekbertps', $this->data);
    }

    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan TPS';
    return view('v_dashboard.laporan.rekbertpsi', $this->data);
  }

  // Laporan Rekrutan Berdasarkan Indikator
  public function rekberi(Request $r)
  {
    if ($r->has('indikator')) {
      $validator = Validator::make($r->all(), [
        'indikator' => 'string|exists:indikator,indikator_id'
      ]);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekberts')->with('error', 'Data tidak ditemukan');
      $this->data['indikator'] = \App\Models\IndikatorModel::where('indikator_id', $r->indikator)->first();
      $this->data['title'] = 'Laporan Rekrutan Berdasarkan Indikator ' . $this->data['indikator'];
      $this->data['rekrutan'] = RekrutanVM::where('indikator_id', $r->indikator)
        ->orderBy('ts_nama', 'asc')
        ->orderBy('kecamatan', 'asc')
        ->orderBy('kelurahan', 'asc')
        ->orderBy('nama', 'asc')
        ->orderBy('tps', 'asc')
        ->get();
      return view('v_dashboard.laporan.rekberi', $this->data);
    }
    $this->data['title'] = 'Laporan Rekrutan Berdasarkan Indikator';
    $this->data['indikator'] = \App\Models\IndikatorModel::all();
    return view('v_dashboard.laporan.rekberii', $this->data);
  }

  // Laporan Data Target Per TPS Berdasarkan Kecamatan
  public function rekbertarkec(Request $r)
  {
    if ($r->has('kec')) {
      $validator = Validator::make($r->all(), ['kec' => 'string|exists:data_dpt,kecamatan']);
      if ($validator->fails()) return redirect()->route('dashboard.laporan.rekbertarkec')->with('error', 'Data tidak ditemukan');
      $this->data['kecamatan'] = $r->kecamatan;
      $this->data['title'] = 'Laporan Target Kecamatan ' . $this->data['kecamatan'];
      $this->data['kecamatan_target'] = TargetView::where('kecamatan', $r->kec)->get()->groupBy('kelurahan')->toArray();

      return view('v_dashboard.laporan.rekbertarkec', $this->data);
    }
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Laporan Target Berdasarkan Kecamatan';
    return view('v_dashboard.laporan.rekbertarkeci', $this->data);
  }
}
