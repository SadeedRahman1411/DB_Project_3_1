<?php

namespace App\Http\Controllers\WorkSubmission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WorkSubmissionController extends Controller
{
    /**
     * Index: Show submissions depending on role
     */
    public function index($jobId)
    {
        $user = Auth::user();

        // Check if applicant
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if ($applicant) {
            $workSubmit = DB::selectOne("
                SELECT ws.*, ws.feedback, ws.rating
                FROM work_submits ws
                WHERE ws.job_id = ? AND ws.applicant_id = ?
            ", [$jobId, $applicant->id]);

            return view('work-submit.index', compact('workSubmit', 'jobId', 'applicant'));
        }

        // Else check if organization
        $organization = DB::selectOne("SELECT id FROM organizations WHERE user_id = ?", [$user->id]);
        if ($organization) {
            $workSubmissions = DB::select("
                SELECT ws.id, ws.applicant_id, ws.work_file_path, ws.feedback, ws.rating, a.name AS applicant_name
                FROM work_submits ws
                JOIN applicants a ON ws.applicant_id = a.id
                WHERE ws.job_id = ?
            ", [$jobId]);

            return view('work-check.index', compact('workSubmissions', 'jobId'));
        }

        return redirect()->route('profile.page')->with('error', 'Unauthorized access.');
    }

    /**
     * Applicant: Store or update work submission
     */
    public function store(Request $request, $jobId)
    {
        $request->validate([
            'work_file_path' => 'required|url',
        ]);

        $user = Auth::user();
        $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
        if (!$applicant) {
            return redirect()->route('profile.page')->with('error', 'You are not an applicant.');
        }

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
     * Organization: Update feedback & rating (1–5 only)
     */
    public function updateFeedback(Request $request, $submissionId)
    {
        $request->validate([
            'feedback' => 'nullable|string|max:1000',
            'rating'   => 'nullable|integer|min:1|max:5',
        ]);

        $user = Auth::user();
        $organization = DB::selectOne("SELECT id FROM organizations WHERE user_id = ?", [$user->id]);
        if (!$organization) {
            return redirect()->route('profile.page')->with('error', 'Unauthorized access.');
        }

        DB::beginTransaction();
        try {
            $submission = DB::selectOne("SELECT id FROM work_submits WHERE id = ?", [$submissionId]);
            if (!$submission) {
                DB::rollBack();
                return back()->with('error', 'Submission not found.');
            }

            DB::update("
                UPDATE work_submits
                SET feedback = ?, rating = ?, updated_at = NOW()
                WHERE id = ?
            ", [$request->feedback, $request->rating, $submissionId]);

            DB::commit();
            return back()->with('success', 'Feedback and rating updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update feedback: '.$e->getMessage());
        }
    }
}
