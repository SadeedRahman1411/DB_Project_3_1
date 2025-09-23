<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\ApplicantsFilter;

class ApplicantsController extends Controller
{
    /**
     * Display a listing of applicants using raw SQL.
     */
    public function index(Request $request)
    {
        $filter = new ApplicantsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        // Base SQL query
        $sql = "
            SELECT a.id, a.user_id, a.address, a.qualification, a.resume, a.cover_letter,
                   u.name, u.email, u.profile_picture
            FROM applicants a
            JOIN users u ON a.user_id = u.id
            WHERE 1=1 $whereSql
            ORDER BY a.id ASC
        ";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $applicants = DB::select($sql, $bindings);

        $result = [];
        foreach ($applicants as $applicant) {
            $data = [
                'id' => $applicant->id,
                'userId' => $applicant->user_id,
                'name' => $applicant->name,
                'email' => $applicant->email,
                'profilePicture' => $applicant->profile_picture,
                'address' => $applicant->address,
                'qualification' => $applicant->qualification,
                'resume' => $applicant->resume ? asset('storage/' . $applicant->resume) : null,
                'coverLetter' => $applicant->cover_letter ? asset('storage/' . $applicant->cover_letter) : null,
            ];

            // Optional eager loads
            if ($request->query('includeApplicantContacts')) {
                $contacts = DB::select("
                    SELECT id, applicant_id, type, value
                    FROM applicant_contacts
                    WHERE applicant_id = ?
                    ".($request->has('type.eq') ? "AND type = ?" : ""),
                    $request->has('type.eq') ? [$applicant->id, $request->query('type')['eq']] : [$applicant->id]
                );
                $data['contacts'] = $contacts;
            }

            if ($request->query('includeJobCompletions')) {
                $jobsCompleted = DB::select("
                    SELECT jc.id, jc.applicant_id, jc.job_id, jc.completed_at
                    FROM job_completions jc
                    WHERE jc.applicant_id = ?
                ", [$applicant->id]);
                $data['jobsCompleted'] = $jobsCompleted;
            }

            if ($request->query('includeCurrentJobs')) {
                $currentJobs = DB::select("
                    SELECT cj.id, cj.applicant_id, cj.job_id, cj.started_at
                    FROM current_jobs cj
                    WHERE cj.applicant_id = ?
                ", [$applicant->id]);
                $data['currentJobs'] = $currentJobs;
            }

            if ($request->query('includeApplicantSkillsets')) {
                $skills = DB::select("
                    SELECT asf.id, asf.applicant_id, asf.skill_id, s.skill_name
                    FROM applicant_skillsets asf
                    JOIN skills s ON asf.skill_id = s.id
                    WHERE asf.applicant_id = ?
                ", [$applicant->id]);
                $data['applicantSkillsets'] = $skills;
            }

            $result[] = $data;
        }

        // Total count for pagination
        $totalCountSql = "
            SELECT COUNT(*) as total
            FROM applicants a
            JOIN users u ON a.user_id = u.id
            WHERE 1=1 $whereSql
        ";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $result,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Store a newly created applicant.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'address' => 'nullable|string',
            'qualification' => 'nullable|string',
            'resume' => 'nullable|string',
            'cover_letter' => 'nullable|string',
        ]);

        try {
            $id = DB::table('applicants')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $applicant = DB::selectOne("
                SELECT a.id, a.user_id, a.address, a.qualification, a.resume, a.cover_letter,
                       u.name, u.email, u.profile_picture
                FROM applicants a
                JOIN users u ON a.user_id = u.id
                WHERE a.id = ?
            ", [$id]);

            return response()->json(['data' => $applicant], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create applicant', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Show a specific applicant.
     */
    public function show($id)
    {
        $applicant = DB::selectOne("
            SELECT a.id, a.user_id, a.address, a.qualification, a.resume, a.cover_letter,
                   u.name, u.email, u.profile_picture
            FROM applicants a
            JOIN users u ON a.user_id = u.id
            WHERE a.id = ?
        ", [$id]);

        if (!$applicant) {
            return response()->json(['error' => 'Applicant not found'], 404);
        }

        return response()->json(['data' => $applicant]);
    }

    /**
     * Update a specific applicant.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'address' => 'nullable|string',
            'qualification' => 'nullable|string',
            'resume' => 'nullable|string',
            'cover_letter' => 'nullable|string',
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('applicants')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Applicant not found or nothing changed'], 404);
            }

            $applicant = DB::selectOne("
                SELECT a.id, a.user_id, a.address, a.qualification, a.resume, a.cover_letter,
                       u.name, u.email, u.profile_picture
                FROM applicants a
                JOIN users u ON a.user_id = u.id
                WHERE a.id = ?
            ", [$id]);

            return response()->json(['data' => $applicant]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update applicant', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a specific applicant.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('applicants')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Applicant deleted successfully']);
            }

            return response()->json(['error' => 'Applicant not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete applicant', 'message' => $e->getMessage()], 500);
        }
    }




/**
 * View applicants for organizations with restricted info.
 * Sensitive info like email, address, user_id are hidden.
 * Includes skills and contacts.
 */
public function viewForOrganization(Request $request)
{
    $filter = new \App\Filters\V1\ApplicantsFilter();
    $whereSql = $filter->getWhereClause($request);
    $bindings = $filter->getBindings();

    // Base query: only expose safe columns
    $sql = "
        SELECT a.id, u.name, a.qualification
        FROM applicants a
        JOIN users u ON a.user_id = u.id
        WHERE 1=1 $whereSql
        ORDER BY a.id ASC
    ";

    // Pagination
    $perPage = (int) $request->query('per_page', 10);
    $page = (int) $request->query('page', 1);
    $offset = ($page - 1) * $perPage;

    $sql .= " LIMIT ? OFFSET ?";
    $bindings[] = $perPage;
    $bindings[] = $offset;

    $applicants = DB::select($sql, $bindings);

    $result = [];
    foreach ($applicants as $applicant) {
        $data = [
            'id' => $applicant->id,
            'name' => $applicant->name,
            'qualification' => $applicant->qualification,
        ];

        // Include applicant contacts
        $contacts = DB::select("
            SELECT id, applicant_id, type, value
            FROM applicant_contacts
            WHERE applicant_id = ?
        ", [$applicant->id]);
        $data['contacts'] = $contacts;

        // Include applicant skills
        $skills = DB::select("
            SELECT s.id, s.skill_name
            FROM applicant_skillsets asf
            JOIN skills s ON asf.skill_id = s.id
            WHERE asf.applicant_id = ?
        ", [$applicant->id]);
        $data['skills'] = $skills;

        $result[] = $data;
    }
}






      public function storeFile(Request $request, $applicantId)
    {
        $request->validate([
            'type' => 'required|in:resume,cover_letter',
            'file' => 'required|file|mimes:pdf|max:10240', // max 64kb
        ]);

        $file = $request->file('file');
        $binary = file_get_contents($file->getRealPath());

        $column = $request->type; // 'resume' or 'cover_letter'

        DB::table('applicants')->where('id', $applicantId)->update([
            $column => $binary,
            'updated_at' => now()
        ]);

        return response()->json([
            'message' => ucfirst($column) . ' stored successfully in database.'
        ], 201);
    }

    /**
     * Update a PDF file in the database (same logic as store).
     */
    public function updateFile(Request $request, $applicantId)
    {
        return $this->storeFile($request, $applicantId);
    }

    /**
     * Download PDF from database.
     */
    public function downloadFile(Request $request, $applicantId, $type)
    {
        if (!in_array($type, ['resume', 'cover_letter'])) {
            return response()->json(['error' => 'Invalid file type'], 400);
        }

        $applicant = DB::table('applicants')->where('id', $applicantId)->first();

        if (!$applicant || !$applicant->$type) {
            return response()->json(['error' => ucfirst($type) . ' not found'], 404);
        }

        return response($applicant->$type, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$type.'_'.$applicantId.'.pdf"');
    }

    /**
     * View PDF in browser from database.
     */
    public function viewFile(Request $request, $applicantId, $type)
    {
        if (!in_array($type, ['resume', 'cover_letter'])) {
            return response()->json(['error' => 'Invalid file type'], 400);
        }

        $applicant = DB::table('applicants')->where('id', $applicantId)->first();

        if (!$applicant || !$applicant->$type) {
            return response()->json(['error' => ucfirst($type) . ' not found'], 404);
        }

        return response($applicant->$type, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="'.$type.'_'.$applicantId.'.pdf"');
    }
}
