<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

use App\Models\AuthLoginModel as AuthLogin;

class AuthController extends Controller
{
  public function login()
  {
    if (auth()->check()) {
      return redirect()->route('dashboard');
    }
    $this->data['title'] = 'Login';
    return view('v_auth.login', $this->data);
  }

  public function authenticate(Request $request)
  {
    $credentials = $request->validate([
      'identity' => ['required', 'string'],
      'password' => ['required']
    ]);

    if ($this->attemptLogin($credentials)) {
      $request->session()->regenerate();

      // Log Login Success
      AuthLogin::create([
        'user_id' => auth()->user()->id,
        'identifier' => $credentials['identity'],
        'user_agent' => $request->userAgent(),
        'ip_address' => $request->ip(),
        'is_successful' => true,
      ]);
      return redirect()->intended('dashboard');
    }

    // Log Login Failed
    AuthLogin::create([
      'identifier' => $credentials['identity'],
      'user_agent' => $request->userAgent(),
      'ip_address' => $request->ip(),
      'is_successful' => false,
    ]);

    return back()->with('loginError', 'Username or Password is incorrect!');
  }

  public function logout(Request $request): RedirectResponse
  {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('auth.login');
  }

  private function attemptLogin($credentials)
  {
    return Auth::attempt(['email' => $credentials['identity'], 'password' => $credentials['password']]) ||
      Auth::attempt(['username' => $credentials['identity'], 'password' => $credentials['password']]);
  }
}
