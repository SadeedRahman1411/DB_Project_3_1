<?php

namespace App\Http\Controllers\WorkSubmission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WorkSubmitController extends Controller
{
    /**
     * Show the work submission page for an applicant for a specific job
     */
    public function create($jobId)
    {
        $user = Auth::user();
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if (!$applicant) return redirect()->route('profile.page')->with('error', 'You are not an applicant.');

        $currentJob = DB::selectOne("
            SELECT * FROM current_jobs WHERE job_id = ? AND applicant_id = ?
        ", [$jobId, $applicant->id]);

        $workSubmit = DB::selectOne("
            SELECT * FROM work_submits WHERE job_id = ? AND applicant_id = ?
        ", [$jobId, $applicant->id]);

        return view('work-submit.index', compact('currentJob', 'workSubmit'));
    }

    /**
     * Show work submission (index)
     */
    public function index($jobId)
    {
        $user = Auth::user();
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if (!$applicant) return redirect()->route('profile.page')->with('error', 'You are not an applicant.');

        $workSubmit = DB::selectOne("
            SELECT * FROM work_submits WHERE job_id = ? AND applicant_id = ?
        ", [$jobId, $applicant->id]);

        return view('work-submit.index', compact('workSubmit', 'jobId', 'applicant'));
    }

    /**
     * Store or update work submission (transaction-safe)
     */
    public function store(Request $request, $jobId)
    {
        $request->validate([
            'work_file_path' => 'required|url',
        ]);

        $user = Auth::user();
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if (!$applicant) return redirect()->route('profile.page')->with('error', 'You are not an applicant.');

        DB::beginTransaction();
        try {
            $existing = DB::selectOne("
                SELECT id FROM work_submits WHERE job_id = ? AND applicant_id = ?
            ", [$jobId, $applicant->id]);

            if ($existing) {
                DB::update("
                    UPDATE work_submits 
                    SET work_file_path = ?, updated_at = NOW()
                    WHERE id = ?
                ", [$request->work_file_path, $existing->id]);
            } else {
                DB::insert("
                    INSERT INTO work_submits (job_id, applicant_id, work_file_path, created_at, updated_at)
                    VALUES (?, ?, ?, NOW(), NOW())
                ", [$jobId, $applicant->id, $request->work_file_path]);
            }

            DB::commit();
            return back()->with('success', 'Work submission saved successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to save submission: '.$e->getMessage());
        }
    }

    /**
     * Update work submission (transaction-safe)
     */
    public function update(Request $request, $jobId)
    {
        $request->validate([
            'work_file_path' => 'required|url',
        ]);

        $user = Auth::user();
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if (!$applicant) return redirect()->route('profile.page')->with('error', 'You are not an applicant.');

        DB::beginTransaction();
        try {
            $workSubmit = DB::selectOne("
                SELECT id FROM work_submits WHERE job_id = ? AND applicant_id = ?
            ", [$jobId, $applicant->id]);

            if (!$workSubmit) {
                DB::rollBack();
                return back()->with('error', 'No submission found to update.');
            }

            DB::update("
                UPDATE work_submits 
                SET work_file_path = ?, updated_at = NOW()
                WHERE id = ?
            ", [$request->work_file_path, $workSubmit->id]);

            DB::commit();
            return back()->with('success', 'Work submission updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update submission: '.$e->getMessage());
        }
    }
}
