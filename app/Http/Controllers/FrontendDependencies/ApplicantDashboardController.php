<?php

namespace App\Http\FrontendDependencies\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ApplicantDashboardController extends Controller
{
   public function index()
    {
        return view('dashboard.applicant');
    }
}
