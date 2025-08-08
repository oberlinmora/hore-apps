<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;
use App\Models\DPTModel;
use App\Models\IndikatorModel;
use App\Models\TSModel;
use App\Models\TSViewModel as TSView;

use Illuminate\Support\Facades\DB;

class APIController extends Controller
{
  public function getKecamatan()
  {
    // return DPTModel::select('kecamatan')->distinct()->get();
    //  convert to raw query
    return DB::select('SELECT DISTINCT kecamatan FROM data_dpt');
  }

  public function getKelurahan(Request $request)
  {
    // return DPTModel::select('kelurahan')->where('kecamatan', $request->kecamatan)->distinct()->get();
    //  convert to raw query
    return DB::select('SELECT DISTINCT kelurahan FROM data_dpt WHERE kecamatan = ?', [$request->kecamatan]);
  }

  public function getTPS(Request $request)
  {
    // return DPTModel::select('tps')->where('kecamatan', $request->kecamatan)->where('kelurahan', $request->kelurahan)->distinct()->get();
    //  convert to raw query
    return DB::select('SELECT DISTINCT tps FROM data_dpt WHERE kecamatan = ? AND kelurahan = ?', [$request->kecamatan, $request->kelurahan]);
  }

  public function getDPT(Request $request)
  {
    return DPTModel::select('data_dpt.*', 'r.rekrutan_id', 'r.ts_id', 'dts.nama AS ts_nama', 'tsj.nama as ts_jalur', DB::raw('IF(its.ts_id IS NOT NULL, 1, 0) AS is_ts'))
      ->leftjoin('ts AS its', 'data_dpt.dpt_id', '=', 'its.dpt_id')
      ->leftjoin('data_rekrutan AS r', 'data_dpt.dpt_id', '=', 'r.dpt_id')
      ->leftjoin('ts', 'r.ts_id', '=', 'ts.ts_id')
      ->leftjoin('data_dpt AS dts', 'ts.dpt_id', '=', 'dts.dpt_id')
      ->leftjoin('ts_jalur AS tsj', 'ts.ts_jalur_id', '=', 'tsj.ts_jalur_id')
      ->where('data_dpt.nama', 'like', '%' . $request->q . '%')
      ->limit(20)
      ->get();
  }

  public function getTS(Request $request)
  {
    $model = TSView::select('ts_id', 'nama', 'jk', 'alamat', 'kecamatan', 'kelurahan', 'tps', 'ts_jalur', 'ts_jalur_id');

    if ($request->has('id')) {
      $model->where('ts_id', $request->id);
    }
    if ($request->has('q')) {
      $model->where('nama', 'like', '%' . $request->q . '%');
    }
    if ($request->has('kec')) {
      $model->where('kecamatan', $request->kec);
    }
    if ($request->has('kel')) {
      $model->where('kelurahan', $request->kel);
    }
    if ($request->has('tps')) {
      $model->where('tps', $request->tps);
    }
    if ($request->has('jalur')) {
      $model->where('ts_jalur', $request->jalur);
    }
    if ($request->has('jalur_id')) {
      $model->where('ts_jalur_id', $request->jalur_id);
    }

    $model->limit(20);
    return $model->get();
  }
}
