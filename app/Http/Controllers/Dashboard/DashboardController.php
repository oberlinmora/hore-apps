<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use App\Models\DPTModel as DPT;
use App\Models\RekrutanModel as Rekrutan;
use App\Models\RekrutanViewModel as RekrutanView;
use App\Models\TSModel as TS;
use App\Models\TSViewModel as TSView;
use App\Models\TargetViewModel as TargetView;
use App\Models\SaksiModel as Saksi;
use App\Models\SaksiModel;
use App\Models\SaksiViewModel as SaksiView;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['title'] = 'Dashboard';

    if (auth()->user()->hasRole('TS')) {
      $this->data['rekrutan'] = RekrutanView::select('nama', 'ts_nama', 'created_at')
        ->orderBy('updated_at', 'desc')->where('ts_id', auth()->user()->ts_id)->limit(5)->get();
    }

    if (auth()->user()->hasRole(['ADMIN', 'SUPERADMIN'])) {
      $this->data['rekrutan'] = RekrutanView::orderBy('updated_at', 'desc')->limit(5)->get();
      $countData =  DB::select(
        'SELECT
        (SELECT COUNT(*) FROM data_dpt) AS count_dpt,
        (SELECT COUNT(*) FROM data_rekrutan) AS count_rekrutan,
        (SELECT COUNT(*) FROM ts) as count_ts,
        (SELECT COUNT(*) FROM data_saksi) as count_saksi'
      );
      $this->data['info'] = [
        ['title' => 'DPT', 'icon' => 'ri-database-2-line', 'count' => $countData[0]->count_dpt],
        ['title' => 'Rekrutan', 'icon' => 'ri-folder-user-line', 'count' => $countData[0]->count_rekrutan],
        ['title' => 'Tim Sukses', 'icon' => 'ri-git-merge-line', 'count' => $countData[0]->count_ts],
        ['title' => 'Saksi', 'icon' => 'ri-account-pin-circle-line', 'count' => $countData[0]->count_saksi],
      ];

      // Target Statistik
      $this->data['chartdata_target'] =
        // DB::table('data_dpt')
        // ->select('data_dpt.kecamatan', DB::raw('COUNT(dr.rekrutan_id) AS rekrutan'), DB::raw('COUNT(dt.target) as target'))
        // ->leftJoin('data_rekrutan AS dr', 'data_dpt.dpt_id', '=', 'dr.dpt_id')
        // ->leftJoin('data_target AS dt', fn ($j) => $j->on('data_dpt.kecamatan', '=', 'dt.kecamatan')->on('data_dpt.kelurahan', '=', 'dt.kelurahan')->on('data_dpt.tps', '=', 'dt.tps'))
        // ->groupBy('data_dpt.kecamatan' , 'dt.target')
        // ->orderBy('data_dpt.kecamatan')
        // ->get()
        // ->toArray();

        TargetView::select([
          'kecamatan',
          DB::raw('SUM(dpt) as dpt'),
          DB::raw('SUM(rekrutan) as rekrutan'),
          DB::raw('SUM(target) as target')
        ])->groupBy(['kecamatan'])->get();
    }

    return view('v_dashboard.dashboard', $this->data);
  }
}
