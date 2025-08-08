<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\JalurTSModel as JalurTS;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;

class JalurTSController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['allJalurTS'] = JalurTS::select('ts_jalur.ts_jalur_id', 'nama', DB::raw('COUNT(DISTINCT ts.dpt_id) as count_ts'), DB::raw('COUNT(DISTINCT dr.rekrutan_id) AS count_rekrutan'))
      ->leftjoin('ts', 'ts_jalur.ts_jalur_id', '=', 'ts.ts_jalur_id')
      ->leftjoin('data_rekrutan AS dr', 'dr.ts_id', '=', 'ts.ts_id')
      ->groupBy('ts_jalur.ts_jalur_id', 'nama')
      ->paginate(50);
    $this->data['title'] = 'Jalur TS';
    return view('v_dashboard.jalurts', $this->data);
  }
  public function store(Request $request)
  {
    $validate = $request->validate([
      'nama'          => 'required|unique:ts_jalur,nama'
    ], [
      'nama.required' => 'Nama Jalur TS harus diisi.',
      'nama.unique'   => 'Nama Jalur TS sudah ada.'
    ]);
    $validate['nama'] = strtoupper($validate['nama']);
    JalurTS::create($validate);
    return redirect()->route('dashboard.jalurts.index')->with('success', 'Jalur TS (' . $validate['nama'] . ') berhasil ditambahkan!');
  }
  public function update(Request $request, int $id)
  {
    $jalurts = JalurTS::findOrFail($id);
    $validate = $request->validate([
      'nama'          => 'required|unique:ts_jalur,nama'
    ], [
      'nama.required' => 'Nama Jalur TS harus diisi.',
      'nama.unique'   => 'Nama Jalur TS sudah ada.'
    ]);
    $validate['nama'] = strtoupper($validate['nama']);
    $jalurts->update($validate);
    Alert::success('Berhasil', "Jalur TS ($jalurts->nama) berhasil diubah!");
    return redirect()->route('dashboard.jalurts.index')->with('success', "Jalur TS ($jalurts->nama) berhasil diubah!");
  }

  public function destroy(int $id)
  {
    $jalurts = JalurTS::withCount('ts')->findOrFail($id);
    if ($jalurts->ts_count > 0) {
      return redirect()->route('dashboard.jalurts.index')->with('error', "Jalur TS ($jalurts->nama) tidak dapat dihapus karena masih memiliki TS!");
    }
    $jalurts->delete();
    return redirect()->route('dashboard.jalurts.index')->with('success', "Jalur TS ($jalurts->nama) berhasil dihapus!");
  }
}
