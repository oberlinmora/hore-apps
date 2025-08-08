<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AuthLoginModel as AuthLogin;

class LogController extends Controller
{
  public function __construct()
  {
    parent::__construct();
  }
  public function index()
  {
    $this->data['title'] = 'Log Login';
    $this->data['logs'] = AuthLogin::orderBy('created_at', 'desc')->paginate(50);
    return view('v_dashboard.logs.login', $this->data);
  }
}
