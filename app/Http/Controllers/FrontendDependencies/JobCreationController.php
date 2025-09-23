<?php

namespace App\Http\Controllers\FrontendDependencies;

use App\Http\Controllers\FrontendDependencies\JobCreation\JobCreationIndexController;
use App\Http\Controllers\FrontendDependencies\JobCreation\JobCreationStoreController;
use App\Http\Controllers\FrontendDependencies\JobCreation\JobCreationUpdateController;
use App\Http\Controllers\FrontendDependencies\JobCreation\JobCreationDeleteController;
use App\Http\Controllers\FrontendDependencies\JobCreation\JobCreationSkillController;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class JobCreationController extends Controller
{
    public function index() 
    { 
        return app(JobCreationIndexController::class)(); 
    }
    
    public function storeJob(Request $request) 
    { 
        return app(JobCreationStoreController::class)($request); 
    }
    
    public function updateJob(Request $request, $id) 
    { 
        return app(JobCreationUpdateController::class)($request, $id); 
    }
    
    public function deleteJob($id) 
    { 
        return app(JobCreationDeleteController::class)($id); 
    }
    
    public function storeJobSkill(Request $request, $id) 
    { 
        return app(JobCreationSkillController::class)($request, $id); 
    }
}
