<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;

class UsermanController extends Controller
{
  public function index(Request $request)
  {
    $users = User::with('roles');
    // Check if user is not SUPERADMIN then hide SUPERADMIN from the list
    if (!auth()->user()->hasRole('SUPERADMIN')) {
      $users->whereHas('roles', fn ($q) => $q->where('name', '!=', 'SUPERADMIN'));
    }
    
    // Filter role
    if ($request->role && $request->role != '0') {
      $users->whereHas('roles', fn ($q) => $q->where('id', $request->role));
    }
    // Filter by
    if ($request->filter && $request->q != '') {
      switch (intval($request->filter)) {
        case 1:
          $users->where('name', 'like', "%$request->q%");
          break;
        case 2:
          $users->where('username', 'like', "%$request->q%");
          break;
        case 3:
          $users->where('email', 'like', "%$request->q%");
          break;
      }
    } 

    $this->data['title'] = 'User Management';
    $this->data['users'] = $users->paginate(80);
    $this->data['roles'] = auth()->user()->hasRole('SUPERADMIN') ? Role::all() : Role::where('name', '!=', 'SUPERADMIN')->get();
    return view('v_dashboard.userman.index', $this->data);
  }

  public function create()
  {
    $this->data['title'] = 'Create User';
    $this->data['roles'] = auth()->user()->hasRole('SUPERADMIN') ? Role::all() : Role::where('name', '!=', 'SUPERADMIN')->get();
    return view('v_dashboard.userman.create', $this->data);
  }

  public function store(Request $request)
  {
    $roles = auth()->user()->hasRole('SUPERADMIN') ? Role::all() : Role::where('name', '!=', 'SUPERADMIN')->get();
    $rolesid = implode(',', $roles->pluck('id')->toArray());
    $validate = $request->validate([
      "name" => "required|string|max:255",
      "username" => "required|string|max:255|unique:users,username",
      "email" => "required|email:dns|max:255|unique:users,email",
      "password" => "required|string|min:6",
      "role_id" => "required|in:$rolesid",
    ], [
      "name.required" => "Kolom nama harus diisi.",
      "name.string" => "Kolom nama harus berupa string.",
      "name.max" => "Kolom nama tidak boleh lebih dari :max karakter.",
      "email.required" => "Kolom email harus diisi.",
      "userimg.required" => "Kolom image harus diisi.",
      "email.email" => "Email tidak valid.",
      "email.unique" => "Email sudah digunakan.",
      "email.max" => "Kolom email tidak boleh lebih dari :max karakter.",
      "role_name.required" => "Kolom role harus diisi.",
      "password.required" => "Kolom password harus diisi.",
      "password.min" => "Kolom password harus minimal :min karakter.",
    ]);

    $validate['password'] = Hash::make($request->password);

    $user = User::create($validate);
    $user->assignRole($request->role_id);

    session()->flash('success', 'User Created Successfully!');
    return redirect()->route('dashboard.userman.index');
  }

  public function edit(User $user)
  {
    // Check if user is not SUPERADMIN and trying to edit SUPERADMIN
    if (!auth()->user()->hasRole('SUPERADMIN') && $user->hasRole('SUPERADMIN')) {
      session()->flash('error', 'You are not allowed to edit this user!');
      return redirect()->route('dashboard.userman.index');
    }

    $this->data['title'] = 'Edit User';
    $this->data['user'] = $user;
    $this->data['roles'] = auth()->user()->hasRole('SUPERADMIN') ? Role::all() : Role::where('name', '!=', 'SUPERADMIN')->get();
    return view('v_dashboard.userman.edit', $this->data);
  }

  public function update(Request $request, User $user)
  {
    // Check if user is not SUPERADMIN and trying to edit SUPERADMIN
    if (!auth()->user()->hasRole('SUPERADMIN') && $user->hasRole('SUPERADMIN')) {
      session()->flash('error', 'You are not allowed to edit this user!');
      return redirect()->route('dashboard.userman.index');
    }

    $roles = auth()->user()->hasRole('SUPERADMIN') ? Role::all() : Role::where('name', '!=', 'SUPERADMIN')->get();
    $rolesid = implode(',', $roles->pluck('id')->toArray());
    $validate = $request->validate([
      "name" => "required|string|max:255",
      "username" => "required|string|max:255|unique:users,username,$user->id",
      "email" => "required|email|max:255|unique:users,email,$user->id",
      "password" => "nullable|string|min:6",
      "role_id" => "required|in:$rolesid",
    ], [
      "name.required" => "Kolom nama harus diisi.",
      "name.string" => "Kolom nama harus berupa string.",
      "name.max" => "Kolom nama tidak boleh lebih dari :max karakter.",
      "email.required" => "Kolom email harus diisi.",
      "email.email" => "Email tidak valid.",
      "email.unique" => "Email sudah digunakan.",
      "email.max" => "Kolom email tidak boleh lebih dari :max karakter.",
      "role_id.required" => "Kolom role harus diisi.",
      "role_id.in" => "Role tidak valid.",
    ]);

    if ($request->password) {
      $validate['password'] = Hash::make($request->password);
    } else {
      unset($validate['password']);
    }
    $user->update($validate);
    $user->syncRoles($request->role_id);

    session()->flash('success', 'User Updated Successfully!');
    return redirect()->route('dashboard.userman.index');
  }

  public function destroy(User $user)
  {
    // Only SUPERADMIN can delete user
    if(!auth()->user()->hasRole('SUPERADMIN')){
      session()->flash('error', 'You are not allowed to delete user!');
      return redirect()->route('dashboard.userman.index');
    }

    // Check if user is not SUPERADMIN and trying to delete SUPERADMIN
    // if (!auth()->user()->hasRole('SUPERADMIN') && $user->hasRole('SUPERADMIN')) {
    //   session()->flash('error', 'You are not allowed to delete this user!');
    //   return redirect()->route('dashboard.userman.index');
    // }

    $user->delete();
    session()->flash('success', 'User Deleted Successfully!');
    return redirect()->route('dashboard.userman.index');
  }
}
