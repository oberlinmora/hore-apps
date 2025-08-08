<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\VoucherView;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\AES256ECBController as AES256ECB;
use App\Models\RekrutanViewModel as RekrutanView;
use App\Models\VoucherItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RealRashid\SweetAlert\Facades\Alert;

class VoucherController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index(Request $request)
  {
    $this->data['title'] = 'Voucher';
    $this->data['vouchers'] = Voucher::all();
    return view('v_dashboard.voucher.index', $this->data);
  }

  public function scan()
  {
    $this->data['title'] = 'Scan Voucher';
    return view('v_dashboard.voucher.scan', $this->data);
  }

  public function detail(Request $request)
  {
    $validator = validator::make($request->all(), [
      'code' => 'required|string|exists:data_vouchers,code|min:36|max:36',
    ], [
      'code.required' => 'Kode voucher tidak boleh kosong',
      'code.exists' => 'Kode voucher tidak valid',
      'code.min' => 'Kode voucher tidak valid',
      'code.max' => 'Kode voucher tidak valid',
    ]);

    if ($validator->fails()) {
      $errors = join('|', $validator->errors()->all());
      return response()->json(['errors' => $errors], 400);
    }

    $voucher = VoucherView::where('code', $request->code)->first();
    return response()->json([
      'message' => 'Voucher ditemukan',
      'data' => $voucher,
    ]);
  }

  public function claimbynik()
  {
    $this->data['title'] = 'Claim Voucher by NIK';
    return view('v_dashboard.voucher.claimbynik', $this->data);
  }

  public function searchnik(Request $request)
  {
    return RekrutanView::where('nik', 'like', "$request->nik%")->limit(10)->get();
  }

  public function searchvoucher(Request $request)
  {
    $validated = $request->validate([
      "code" => "required|string",
    ], [
      'code.required' => 'Kode voucher tidak boleh kosong',
      'code.min' => 'Kode voucher tidak valid',
      'code.max' => 'Kode voucher tidak valid',
    ]);

    $validated['code'] = explode('-', $validated['code'])[1];
    $voucher = Voucher::where('id', $validated['code'])->first();

    if (empty($voucher)) {
      return response()->json(['errors' => 'Kode voucher tidak valid'], 400);
    }

    return response()->json([
      'message' => 'Voucher ditemukan',
      'data' => $voucher,
    ]);
  }

  public function process_claimbynik(Request $request)
  {
    $validated = $request->validate([
      "voucher_id"  => "required|exists:data_vouchers,id",
      "rekrutan_id" => "required|exists:data_rekrutan,rekrutan_id",
    ], [
      "voucher_id.required"   => "Kode voucher tidak boleh kosong",
      "voucher_id.exists"     => "Kode voucher tidak valid",
      "voucher_id.min"        => "Kode voucher tidak valid",
      "voucher_id.max"        => "Kode voucher tidak valid",
      "rekrutan_id.required"  => "Rekrutan ID tidak boleh kosong",
      "rekrutan_id.exists"    => "Rekrutan ID tidak valid",
      "rekrutan_id.unique"    => "Rektutan sudah pernah claim voucher ini!",
    ]);

    $isExist = VoucherItem::where('rekrutan_id', $validated['rekrutan_id'])->where('voucher_id', $validated['voucher_id'])->first();
    if ($isExist) return redirect()->route('dashboard.voucher.claimbynik')->with('error', 'Rektutan sudah pernah claim voucher ini!');

    $voucher = Voucher::where('id', $request->voucher_id)->first();
    VoucherItem::create([
      'voucher_id' => $voucher->id,
      'rekrutan_id' => $validated['rekrutan_id'],
      'created_by' => auth()->user()->id,
    ]);

    return redirect()->route('dashboard.voucher.claimbynik')->with('success', 'Voucher berhasil di claim');
  }

  public function store(Request $request)
  {
    $validated = $request->validate([
      "name" => "required|string|max:100|unique:data_vouchers",
      "description" => "nullable|string|max:255",
    ], [
      'name.required' => 'Nama voucher tidak boleh kosong',
      'name.max' => 'Nama voucher maksimal 100 karakter',
      'description.required' => 'Deskripsi voucher tidak boleh kosong',
      'description.max' => 'Deskripsi voucher maksimal 255 karakter',
    ]);

    Voucher::create($validated);

    Alert::success('Success', "Voucher berhasil ditambahkan!");
    return redirect()->route('dashboard.voucher.index')->with('success', "Voucher berhasil ditambahkan!");
  }

  public function update(Request $request, Voucher $voucher)
  {
    $validated = $request->validate([
      "name" => "required|string|max:100|unique:data_vouchers,name,$voucher->id",
      "description" => "nullable|string|max:255",
    ], [
      'name.required' => 'Nama voucher tidak boleh kosong',
      'name.max' => 'Nama voucher maksimal 100 karakter',
      'description.required' => 'Deskripsi voucher tidak boleh kosong',
      'description.max' => 'Deskripsi voucher maksimal 255 karakter',
    ]);

    $voucher->update($validated);

    Alert::success('Success', "Voucher berhasil diupdate!");
    return redirect()->route('dashboard.voucher.index')->with('success', "Voucher berhasil diupdate!");
  }
  public function destroy(Voucher $voucher)
  {
    $voucher->delete();
    Alert::success('Success', "Voucher berhasil dihapus!");
    return redirect()->route('dashboard.voucher.index')->with('success', "Voucher berhasil dihapus!");
  }

  public function show(Voucher $voucher)
  {
    $this->data['title'] = 'Detail Voucher';
    $this->data['voucher'] = $voucher;
    $this->data['voucher_items'] = VoucherItem::with(['rekrutan', 'user'])->where('voucher_id', $voucher->id)->paginate(100);

    // dd($data['voucher_items']);

    return view('v_dashboard.voucher.show', $this->data);
  }

  public function laporan(Voucher $voucher)
  {
    $this->data['title'] = "Laporan Claimed Voucher $voucher->name";
    $this->data['voucher'] = $voucher;
    $this->data['claimed_vouchers'] = VoucherItem::with('rekrutan')->where('voucher_id', $voucher->id)->get();
    return view('v_dashboard.voucher.laporan', $this->data);
  }

  public function grafik(Voucher $voucher)
  {
    $data = VoucherItem::select(DB::raw('COUNT(voucher_id) AS total, dp.kecamatan'))
      ->leftJoin('data_rekrutan AS dr', 'voucher_items.rekrutan_id', '=', 'dr.rekrutan_id')
      ->leftJoin('data_dpt AS dp', 'dr.dpt_id', '=', 'dp.dpt_id')
      ->where('voucher_id', $voucher->id)
      ->groupBy('dp.kecamatan')
      ->get();

    if ($data->isEmpty()) {
      Alert::error('Error', 'Data tidak ditemukan');
      return redirect()->back();
    }

    foreach ($data as $d) {
      $this->data['chartdata'][] = ['kecamatan' => $d->kecamatan, 'jumlah' => $d->total];
    }

    $this->data['title'] = "Grafik Voucher $voucher->name";
    $this->data['voucher'] = $voucher;
    return view('v_dashboard.voucher.grafik', $this->data);
  }
}
