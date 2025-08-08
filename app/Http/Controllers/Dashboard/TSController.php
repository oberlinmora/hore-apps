<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\TSModel as TS;
use App\Models\DPTModel as DPT;
use App\Models\TSViewModel as TSView;
use App\Models\JalurTSModel as JalurTS;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

use App\Models\RekrutanViewModel as RekrutanView;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PDF;
use Ramsey\Uuid\Uuid;
use RealRashid\SweetAlert\Facades\Alert;

class TSController extends Controller
{
  public function index(Request $request)
  {
    $this->data['kecamatan']  = DPT::select('kecamatan')->distinct()->get();
    $this->data['kelurahan']  = $request->kecamatan ? DPT::select('kelurahan')->where('kecamatan', $request->kecamatan)->distinct()->get() : null;
    $this->data['allTS']      = TSView::select('*')->orderBy('kecamatan', 'asc')->orderBy('kelurahan', 'asc')->orderBy('tps', 'asc')->orderBy('nama', 'asc');
    $this->data['title']      = 'Tim Sukses';

    if ($request->kecamatan && $request->kecamatan !== 'ALL') {
      $this->data['allTS']->where('kecamatan', $request->kecamatan);
    }

    if ($request->kelurahan && $request->kelurahan !== 'ALL') {
      $this->data['allTS']->where('kelurahan', $request->kelurahan);
    }

    if ($request->filterBy && $request->q) {
      switch (intval($request->filterBy)) {
        case 1:
          $this->data['allTS']->where('nama', 'like', '%' . $request->q . '%');
          break;
        case 2:
          $this->data['allTS']->where('ts_jalur', $request->q);
          break;
      }
    }

    $type = $request->action;
    if ($type == 'print') {
      $this->data['allTS'] = $this->data['allTS']->get();
      return view('v_dashboard.ts.print', $this->data);
    } elseif ($type == 'exportxlsx') {
      $this->data['allTS'] = $this->data['allTS']->get();

      $spreadsheet = new Spreadsheet();
      $sheet = $spreadsheet->getActiveSheet();

      $sheet->setCellValue('A1', 'No');
      $sheet->setCellValue('B1', 'Nama');
      $sheet->setCellValue('C1', 'Jenis Kelamin');
      $sheet->setCellValue('D1', 'Alamat');
      $sheet->setCellValue('E1', 'HP');
      $sheet->setCellValue('F1', 'Kecamatan');
      $sheet->setCellValue('G1', 'Desa/Kelurahan');
      $sheet->setCellValue('H1', 'TPS');
      $sheet->setCellValue('I1', 'Rekrutan');
      $sheet->setCellValue('J1', 'Jalur');

      $sheet->getStyle('A1:J1')->applyFromArray([
        'font' => [
          'bold' => true,
        ]
      ]);

      $i = 2;
      foreach ($this->data['allTS'] as $ts) {
        $sheet->setCellValue('A' . $i, $i - 1);
        $sheet->setCellValue('B' . $i, $ts['nama']);
        $sheet->setCellValue('C' . $i, $ts['jk']);
        $sheet->setCellValue('D' . $i, $ts['alamat']);
        $sheet->setCellValue('E' . $i, $ts['no_hp']);
        $sheet->setCellValue('F' . $i, $ts['kecamatan']);
        $sheet->setCellValue('G' . $i, $ts['kelurahan']);
        $sheet->setCellValue('H' . $i, $ts['tps']);
        $sheet->setCellValue('I' . $i, $ts['rekrutan']);
        $sheet->setCellValue('J' . $i, $ts['ts_jalur']);
        $i++;
      }

      foreach ($sheet->getColumnIterator() as $column) {
        $columnIndex = $column->getColumnIndex();
        $sheet->getColumnDimension($columnIndex)->setAutoSize(true);
      }

      $writer = new Xlsx($spreadsheet);
      // Create a temporary file to store the spreadsheet
      $temp_file = tempnam(sys_get_temp_dir(), 'excel');
      $filename = "TS_" . date('YmdHis') . ".xlsx";

      // Save the spreadsheet to the temporary file
      $writer->save($temp_file);

      // Set headers for download
      $headers = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => "attachment;filename='$filename'",
        'Cache-Control' => 'max-age=0',
      ];

      // Send the file as a response
      return response()->download($temp_file, $filename, $headers)->deleteFileAfterSend(true);
    }

    $this->data['allTS'] = $this->data['allTS']->paginate(50);

    $this->data['allTS']->appends([
      'kecamatan' => $request->kecamatan,
      'kelurahan' => $request->kelurahan,
    ]);

    return view('v_dashboard.ts.index', $this->data);
  }

  public function create(Request $request)
  {
    $this->data['title'] = 'Tambah TS';
    if ($request->id) {
      $checkTS = TSView::where('dpt_id', $request->id)->first();
      if ($checkTS) {
        Alert::error('Error', "{$checkTS->nama} sudah terdaftar menjadi TS!");
        return redirect()->route('dashboard.ts.index')->with('error', "{$checkTS->nama} sudah terdaftar menjadi TS!");
      }
      $this->data['dpt'] = DPT::where('dpt_id', $request->id)->first();
      if (!$this->data['dpt']) {
        Alert::error('Error', 'Data tidak ditemukan!');
        return redirect()->route('dashboard.ts.index')->with('error', 'Data tidak ditemukan!');
      }
    }

    $this->data['jalur'] = JalurTS::all();
    return view('v_dashboard.ts.create', $this->data);
  }
  public function store(Request $request)
  {
    // Check if DPT is already a TS
    $check = TSView::where('dpt_id', $request->dpt_id)->first();
    if ($check) {
      return redirect()->route('dashboard.ts.index')->with('error', "$check->nama sudah terdaftar menjadi TS!");
    }

    $validate = $request->validate([
      'dpt_id'          => 'required|numeric|exists:data_dpt,dpt_id|unique:ts,dpt_id',
      'ts_jalur_id'     => 'required|exists:ts_jalur,ts_jalur_id',
      'alamat'          => 'nullable|string',
      'no_hp'           => 'required|string|starts_with:08',
      'photo'           => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
      'username'        => 'required|string|unique:users,username',
      'password'        => 'required|string|min:8',
    ], [
      'dpt_id.required' => 'DPT tidak boleh kosong!',
      'dpt_id.unique'   => 'Sudah terdaftar menjadi TS!',
      'alamat.required' => 'Alamat tidak boleh kosong!',
      'alamat.string'   => 'Alamat tidak boleh kosong!',
      'no_hp.required'  => 'No HP tidak boleh kosong!',
      'no_hp.string'    => 'No HP tidak boleh kosong!',
      'photo.max'       => 'Photo maksimal 4MB!',
    ]);

    // Save photo if exists
    if ($request->file('photo')) {
      $validate['photo'] = self::generatePhotoDPT($request->file('photo'), $validate['dpt_id']);
    }

    // Update DPT data and return DPT data
    $dpt = DPT::where('dpt_id', $validate['dpt_id'])->first();
    $dpt->update([
      'alamat'  => $validate['alamat'],
      'no_hp'   => $validate['no_hp'],
      'photo'   => $validate['photo'] ?? $dpt->photo,
    ]);

    // Create new user for TS
    $new_user = User::create([
      'name'      => $dpt->nama,
      'email'     => 'ts' . $validate['username'] . '@rcaleg.app',
      'username'  => 'ts' . $validate['username'],
      'password'  => bcrypt($validate['password']),
    ])->assignRole('TS');

    $validate['user_id'] = $new_user->id;
    TS::create($validate);

    Alert::success('Success', "$dpt->nama berhasil ditambahkan ke TS!");
    return redirect()->route('dashboard.ts.index')->with('success', "$dpt->nama berhasil ditambahkan ke TS!");
  }
  public function edit(TS $ts)
  {
    $this->data['title']  = "Edit TS $ts->nama";
    $this->data['jalur']  = JalurTS::all();
    $this->data['ts']     = TSView::where('ts_id', $ts->ts_id)->first();
    return view('v_dashboard.ts.edit', $this->data);
  }
  public function update(Request $request, TS $ts)
  {
    $validate = $request->validate([
      'ts_jalur_id'  => 'required|numeric|exists:ts_jalur,ts_jalur_id',
      'alamat'    => 'nullable|string',
      'no_hp'     => 'required|string|starts_with:08',
      'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:10240'
    ], [
      'ts_jalur_id.required' => 'Jalur TS tidak boleh kosong!',
      'alamat.required'   => 'Alamat tidak boleh kosong!',
      'no_hp.required'    => 'No HP tidak boleh kosong!',
      'no_hp.starts_with' => 'No HP harus diawali dengan 08!',
      'photo.max'         => 'Photo maksimal 10MB!',
      'photo.image'       => 'Photo harus berupa gambar!',
      'photo.mimes'       => 'Photo harus berformat jpeg, png, jpg!'
    ]);

    $dpt = DPT::where('dpt_id', $ts->dpt_id)->first();

    if ($request->file('photo')) {
      if ($ts->photo) {
        self::deletePhotoDPT($ts->photo);
      }
      $validate['photo'] = self::generatePhotoDPT($request->file('photo'), Uuid::uuid4()->toString());
    }

    $dpt->update($validate);
    $ts->update($validate);
    return redirect()->route('dashboard.ts.index')->with('success', 'TS berhasil diupdate!')->withErrors($validate);
  }
  public function destroy(TS $ts)
  {
    $id = $ts->ts_id;
    $tsView = TSView::where('ts_id', $ts->ts_id)->first();
    // if ($tsView->rekrutan > 0) {
    //   return redirect()->route('dashboard.ts.index')->with('error', 'TS tidak dapat dihapus karena masih memiliki rekrutan!');
    // }
    $ts->user->delete();
    $ts->delete();
    Alert::success('Berhasil', "TS $tsView->nama berhasil dihapus!");
    return redirect()->route('dashboard.ts.index')->with('success', "TS $tsView->nama berhasil dihapus!");
  }
}
