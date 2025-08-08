<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RealRashid\SweetAlert\Facades\Alert;

class AccountController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['title'] = 'Account';
    $this->data['user'] = User::find(auth()->user()->id);
    return view('v_dashboard.account', $this->data);
  }

  public function update(Request $request)
  {
    $user = User::find(auth()->user()->id);
    $updatedData = $request->validate([
      'name' => 'required',
      'username' => "required|unique:users,username,$user->id",
      'email' => "required|email|unique:users,email,$user->id",
    ], [
      'name.required' => 'Kolom nama harus diisi.',
      'email.required' => 'Kolom email harus diisi.',
      'email.email' => 'Kolom email harus berupa email.',
      'username.required' => 'Kolom username harus diisi.',
      'username.unique' => 'Username sudah digunakan.',
      'email.unique' => 'Email sudah digunakan.',
    ]);
    $user->update($updatedData);
    Alert::success('Success', 'Data berhasil diubah.');
    return redirect()->route('dashboard.account.index')->with('success', 'Data berhasil diubah.');
  }

  public function updatePassword(Request $request)
  {
    $user = User::find(auth()->user()->id);
    $validate = $request->validate([
      'old_password' => 'required',
      'new_password' => "required|min:8|different:old_password",
      'confirm_password' => "required|min:8|different:old_password|same:new_password",
    ], [
      'old_password.required' => 'Kolom password lama harus diisi.',
      'new_password.required' => 'Kolom password baru harus diisi.',
      'confirm_password.required' => 'Kolom konfirmasi password harus diisi.',
      'new_password.min' => 'Kolom password baru minimal :min karakter.'
    ]);

    if (Hash::check($validate['old_password'], $user->password)) {
      if ($validate['new_password'] == $validate['confirm_password']) {
        $user->update([
          'password' => Hash::make($validate['new_password'])
        ]);
        Alert::success('Success', 'Password berhasil diubah.');
        return redirect()->route('dashboard.account.index')->with('success', 'Password berhasil diubah.');
      } else {
        Alert::error('Error', 'Konfirmasi password tidak sesuai.');
        return redirect()->route('dashboard.account.index')->with('error', 'Konfirmasi password tidak sesuai.');
      }
    } else {
      Alert::error('Error', 'Password lama tidak sesuai.');
      return redirect()->route('dashboard.account.index')->with('error', 'Password lama tidak sesuai.');
    }
  }
}
