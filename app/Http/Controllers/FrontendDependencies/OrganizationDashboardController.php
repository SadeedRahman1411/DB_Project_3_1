<?php

namespace App\Http\Controllers\FrontendDependencies;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class OrganizationDashboardController extends Controller
{
   public function index()
    {
        return view('dashboard.organization');
    }
}
