<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Ramsey\Uuid\Uuid;
use RealRashid\SweetAlert\Facades\Alert;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use App\Models\DPTModel as DPT;
use App\Models\RekrutanModel as Rekrutan;


class DPTController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }

  public function index(Request $request)
  {
    $this->data['dpt'] = DPT::with(['rekrutan', 'ts', 'saksi'])->select('dpt_id', 'nama', 'jk', 'usia', 'kecamatan', 'kelurahan', 'tps', 'source');
    $this->data['title'] = 'Data DPT';

    if ($request->kecamatan) {
      if ($request->kecamatan !== 'ALL') {
        $this->data['dpt']->where('kecamatan', $request->kecamatan);
      }
      if ($request->kelurahan && $request->kelurahan != 'ALL') {
        $this->data['dpt']->where('kelurahan', $request->kelurahan);
      }
      if ($request->tps) {
        $this->data['dpt']->where('tps', $request->tps);
      }
    }

    if ($request->filterBy && $request->q) {
      switch (intval($request->filterBy)) {
        case 1:
          $this->data['dpt']->where('nama', 'like', "%$request->q%");
          break;
        case 2:
          $this->data['dpt']->where('jk', $request->q);
          break;
        case 3:
          $this->data['dpt']->where('usia', $request->q);
          break;
        case 4:
          $this->data['dpt']->where('tps', $request->q);
          break;
      }
    }

    $type = $request->action;
    if ($type == 'print') {
      if ($request->kecamatan && $request->kecamatan == 'ALL') {
        return redirect()->back()->with('error', 'Pilih Kecamatan terlebih dahulu!');
      }

      if ($request->kelurahan && $request->kelurahan == 'ALL') {
        return redirect()->back()->with('error', 'Pilih Kelurahan terlebih dahulu!');
      }

      $this->data['dpt'] = $this->data['dpt']->get();
      return view('v_dashboard.dpt.print', $this->data);
    } elseif ($type == 'exportxlsx') {
      if ($request->kecamatan && $request->kecamatan == 'ALL') {
        return redirect()->back()->with('error', 'Pilih Kecamatan terlebih dahulu!');
      }
      if ($request->kelurahan && $request->kelurahan == 'ALL') {
        return redirect()->back()->with('error', 'Pilih Kelurahan terlebih dahulu!');
      }
      $this->data['dpt'] = $this->data['dpt']->get();

      $spreadsheet = new Spreadsheet();
      $sheet = $spreadsheet->getActiveSheet();

      $sheet->setCellValue('A1', 'No');
      $sheet->setCellValue('B1', 'Nama');
      $sheet->setCellValue('C1', 'Jenis Kelamin');
      $sheet->setCellValue('D1', 'Usia');
      $sheet->setCellValue('E1', 'Kecamatan');
      $sheet->setCellValue('F1', 'Desa/Kelurahan');
      $sheet->setCellValue('G1', 'TPS');
      $sheet->getStyle('A1:G1')->applyFromArray([
        'font' => ['bold' => true]
      ]);

      $i = 2;
      foreach ($this->data['dpt'] as $d) {
        $sheet->setCellValue("A$i", $i - 1);
        $sheet->setCellValue("B$i", $d['nama']);
        $sheet->setCellValue("C$i", $d['jk']);
        $sheet->setCellValue("D$i", $d['usia']);
        $sheet->setCellValue("E$i", $d['kecamatan']);
        $sheet->setCellValue("F$i", $d['kelurahan']);
        $sheet->setCellValue("G$i", $d['tps']);
        $i++;
      }

      foreach ($sheet->getColumnIterator() as $column) {
        $columnIndex = $column->getColumnIndex();
        $sheet->getColumnDimension($columnIndex)->setAutoSize(true);
      }

      $writer = new Xlsx($spreadsheet);
      // Create a temporary file to store the spreadsheet
      $temp_file = tempnam(sys_get_temp_dir(), 'excel');
      $filename = "DPT_" . date('YmdHis') . ".xlsx";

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

    $this->data['dpt'] = $this->data['dpt']->paginate(100);
    $this->data['dpt']->appends([
      'q' => $request->q,
      'kecamatan' => $request->kecamatan,
      'kelurahan' => $request->kelurahan,
      'tps' => $request->tps,
      'filterBy' => $request->filterBy
    ]);

    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    if ($request->kecamatan) {
      $this->data['kelurahan'] = DPT::select('kelurahan')->where('kecamatan', $request->kecamatan)->distinct()->get();
    }

    return view('v_dashboard.dpt.index', $this->data);
  }

  public function create()
  {
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['title'] = 'Tambah Data DPT';
    return view('v_dashboard.dpt.create', $this->data);
  }

  public function store(Request $request)
  {
    $dataDPT = $request->validate([
      'nama' => 'required|string',
      'jk' => ['required', Rule::in(['L', 'P'])],
      'usia' => 'required|numeric|min:17|max:150',
      'kecamatan' => 'required',
      'kelurahan' => 'required',
      'tps' => 'required|numeric|min:1|max:999',
      'rekrutanQ' => 'nullable'
    ], [
      'nama.required' => 'Nama tidak boleh kosong!',
      'jk.required' => 'Jenis kelamin tidak boleh kosong!',
      'usia.required' => 'Usia tidak boleh kosong!',
      'usia.numeric' => 'Usia harus berupa angka!',
      'usia.min' => 'Usia minimal 17 tahun!',
      'usia.max' => 'Usia maksimal 150 tahun!',
      'kecamatan.required' => 'Kecamatan tidak boleh kosong!',
      'kelurahan.required' => 'Kelurahan tidak boleh kosong!',
      'tps.required' => 'TPS tidak boleh kosong!',
      'tps.numeric' => 'TPS harus berupa angka!',
      'tps.min' => 'TPS minimal 1!',
      'tps.max' => 'TPS maksimal 999!'
    ]);

    if (isset($dataDPT['rekrutanQ'])) {
      $dataRekrutan = $request->validate([
        'alamat' => 'nullable|string',
        'no_hp' => 'nullable|starts_with:08',
        'tgl_lahir' => 'nullable|date',
        'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
        'nik' => 'nullable|numeric|unique:data_dpt,nik|digits:16',
        'nkk' => 'nullable|numeric|digits:16',
        'ts_id' => 'required|numeric|exists:ts,ts_id'
      ], [
        'alamat.string' => 'Alamat tidak boleh kosong!',
        'no_hp.starts_with' => 'No HP harus diawali dengan +62!',
        'tgl_lahir.date' => 'Tanggal lahir tidak boleh kosong!',
        'photo.image' => 'Photo harus berupa gambar!',
        'photo.max' => 'Photo maksimal 10MB!',
        'nik.required' => 'NIK tidak boleh kosong!',
        'nik.numeric' => 'NIK harus berupa angka!',
        'nik.unique' => 'NIK sudah terdaftar!',
        'nkk.numeric' => 'NKK harus berupa angka!',
        'ts_id.required' => 'Field TS tidak boleh kosong!',
        'ts_id.numeric' => 'TS tidak boleh kosong!',
        'ts_id.exists' => 'TS tidak valid!'
      ]);

      if ($request->file('photo')) {
        $dataDPT['photo'] = self::generatePhotoDPT($request->file('photo'), Uuid::uuid4()->toString());
      }

      $dataDPT['alamat'] = $dataRekrutan['alamat'];
      $dataDPT['no_hp'] = $dataRekrutan['no_hp'];
      $dataDPT['tgl_lahir'] = $dataRekrutan['tgl_lahir'];
      $dataDPT['nik'] = $dataRekrutan['nik'];
      $dataDPT['nkk'] = $dataRekrutan['nkk'];
    }

    $dataDPT['nama'] = strtoupper($dataDPT['nama']);
    $dataDPT['kecamatan'] = strtoupper($dataDPT['kecamatan']);
    $dataDPT['kelurahan'] = strtoupper($dataDPT['kelurahan']);
    $dataDPT['source'] = 'MANUAL';

    $newDPT = DPT::create($dataDPT);
    $dataRekrutan['dpt_id'] = $newDPT->dpt_id;

    if (isset($dataDPT['rekrutanQ'])) {
      Rekrutan::create($dataRekrutan);
    }

    Alert::success('Success', "({$dataDPT['nama']}) berhasil ditambahkan ke DPT!");
    return redirect()->route('dashboard.dpt.index')->with('success', "({$dataDPT['nama']}) berhasil ditambahkan ke DPT!");
  }

  public function edit(DPT $dpt)
  {
    if ($dpt->source == 'DPT') {
      Alert::error('Error', 'Sumber Data DPT tidak dapat diubah!');
      return redirect()->route('dashboard.dpt.index')->with('error', 'Sumber Data DPT tidak dapat diubah!');
    }
    $this->data['dpt'] = $dpt;
    $this->data['kecamatan'] = DPT::select('kecamatan')->distinct()->get();
    $this->data['kelurahan'] = DPT::select('kelurahan')->where('kecamatan', $dpt->kecamatan)->distinct()->get();
    $this->data['tps'] = DPT::select('tps')->where('kecamatan', $dpt->kecamatan)->where('kelurahan', $dpt->kelurahan)->distinct()->get();
    $this->data['title'] = 'Edit Data DPT';
    return view('v_dashboard.dpt.edit', $this->data);
  }

  public function update(DPT $dpt, Request $request)
  {
    if ($dpt->source == 'DPT') {
      Alert::error('Error', 'Sumber Data DPT tidak dapat diubah!');
      return redirect()->route('dashboard.dpt.index')->with('error', 'Sumber Data DPT tidak dapat diubah!');
    }

    $updateDPT = $request->validate([
      'nama' => 'required|string',
      'jk' => ['required', Rule::in(['L', 'P'])],
      'usia' => 'required|numeric|min:17|max:150',
      'kecamatan' => 'required',
      'kelurahan' => 'required',
      'tps' => 'required|numeric|min:1|max:999',
    ]);

    $updateDPT['nama'] = strtoupper($updateDPT['nama']);
    $updateDPT['kecamatan'] = strtoupper($updateDPT['kecamatan']);
    $updateDPT['kelurahan'] = strtoupper($updateDPT['kelurahan']);

    $dpt->update($updateDPT);
    Alert::success('Success', "Data DPT ($dpt->nama) berhasil diubah!");
    return redirect()->route('dashboard.dpt.index')->with('success', "Data DPT ($dpt->nama) berhasil diubah!");
  }

  public function destroy(DPT $dpt)
  {
    if ($dpt->source == 'DPT') {
      Alert::error('Error', 'Sumber Data DPT tidak dapat dihapus!');
      return redirect()->route('dashboard.dpt.index')->with('error', 'Sumber Data DPT tidak dapat dihapus!');
    }
    if ($dpt->photo) {
      Storage::delete('img/dpt/' . $dpt->photo);
    }
    $dpt->delete();
    Alert::success('Success', "Data DPT ($dpt->nama) berhasil dihapus!");
    return redirect()->back()->with('success', "Data DPT ($dpt->nama) berhasil dihapus!");
  }
}
