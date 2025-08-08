<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\TargetViewModel as TargetView;
use App\Models\TargetModel as Target;
use App\Models\DPTModel as DPT;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class TargetController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index(Request $request)
  {
    $this->data['title'] = 'Data Target';
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['target'] = TargetView::select('*');

    if ($request->kecamatan) {
      $this->data['target']->where('kecamatan', $request->kecamatan);
    } else {
      $this->data['target']->where('kecamatan', $this->data['kecamatan']->first()['kecamatan']);
    }

    if ($request->kelurahan && $request->kelurahan !== 'ALL') {
      $this->data['target']->where('kelurahan', $request->kelurahan);
    }

    $this->data['target'] = $this->data['target']->get();

    return view("v_dashboard.target.index", $this->data);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create(Request $request)
  {
    $this->data["title"] = "Tambah Target";
    $this->data["kecamatan"] = DPT::select('kecamatan')->distinct()->get();
    $this->data["target"] = TargetView::select('*');
    $this->data['target']->where('kecamatan', $request->kecamatan ?? $this->data['kecamatan']->first()['kecamatan']);
    $this->data['target']->where('kelurahan', $request->kelurahan);

    $this->data["target"] = $this->data["target"]->get();

    return view("v_dashboard.target.create", $this->data);
  }

  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'kecamatan.*' => 'required|string',
      'kelurahan.*' => 'required|string',
      'tps.*'       => 'required|numeric|min:1',
      'target.*'    => 'nullable|numeric|min:0',
    ]);

    foreach ($validatedData['target'] as $key => $value) {
      $validatedData['target'][$key] = $value ?? 0;
      Target::updateOrInsert(
        ['kecamatan' => $validatedData['kecamatan'][$key], 'kelurahan' => $validatedData['kelurahan'][$key], 'tps' => $validatedData['tps'][$key]],
        ['target' => $validatedData['target'][$key]]
      );
    }

    return redirect()->route('dashboard.target.index')->with('success', 'Target berhasil ditambahkan');
  }
}
