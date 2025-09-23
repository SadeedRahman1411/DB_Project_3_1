<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\JobsFilter;
use App\Http\Requests\V1\StoreJobsRequest;
use App\Http\Requests\V1\UpdateJobsRequest;
use App\Http\Resources\V1\JobsResource;
use App\Http\Resources\V1\JobsCollection;

class JobsController extends Controller
{
    /**
     * Display a listing of jobs with raw SQL.
     */
 public function index(Request $request)
{
    // Initialize the JobsFilter
    $filter = new \App\Filters\V1\JobsFilter();

    // Get WHERE clause and bindings
    $whereSql = $filter->getWhereClause($request); 
    $bindings = $filter->getBindings();

    // Base SQL query with explicit table aliases to avoid ambiguity
    // Added: only show jobs with status = 'enlisted'
    $sql = "
        SELECT j.id, j.organization_id, j.title, j.description, j.location,
               j.salary, j.employment_type, j.deadline, j.status,
               o.company_name
        FROM jobs j
        JOIN organizations o ON j.organization_id = o.id
        WHERE j.status = 'enlisted' $whereSql
        ORDER BY j.id ASC
    ";

    // Handle pagination
    $perPage = (int) $request->query('per_page', 10);
    $page = (int) $request->query('page', 1);
    $offset = ($page - 1) * $perPage;

    $sql .= " LIMIT ? OFFSET ?";
    $bindings[] = $perPage;
    $bindings[] = $offset;

    // Execute query
    $jobs = \DB::select($sql, $bindings);

    // Check if skills should be included
    $includeJobSkillsets = $request->query('includeJobSkillsets', false);

    $result = [];
    foreach ($jobs as $job) {
        $jobData = [
            'id' => $job->id,
            'organizationId' => $job->organization_id,
            'companyName' => $job->company_name,
            'title' => $job->title,
            'description' => $job->description,
            'location' => $job->location,
            'employmentType' => $job->employment_type,
            'salary' => $job->salary,
            'deadline' => $job->deadline,
            'status' => $job->status,
        ];

        if ($includeJobSkillsets) {
            $skills = \DB::select("
                SELECT js.id, js.job_id, js.skill_id, s.skill_name
                FROM job_skillsets js
                JOIN skills s ON js.skill_id = s.id
                WHERE js.job_id = ?
            ", [$job->id]);

            $jobData['jobSkillsets'] = array_map(function($s) {
                return [
                    'id' => $s->id,
                    'jobId' => $s->job_id,
                    'skillId' => $s->skill_id,
                    'skillName' => $s->skill_name,
                ];
            }, $skills);
        }

        $result[] = $jobData;
    }

    // Total count for pagination
    $totalCountSql = "
        SELECT COUNT(*) as total
        FROM jobs j
        JOIN organizations o ON j.organization_id = o.id
        WHERE j.status = 'enlisted' $whereSql
    ";
    $totalCount = \DB::selectOne($totalCountSql, $filter->getBindings())->total;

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
     * Show a specific job.
     */
    public function show($id)
    {
        // Raw SQL query to fetch a specific job by ID
        $job = DB::select("SELECT * FROM jobs WHERE id = ?", [$id]);

        if (empty($job)) {
            return response()->json(['error' => 'Job not found'], 404);
        }

        // Return the job data
        return response()->json(['data' => $job[0]]);
    }

    /**
     * Store a newly created job.
     */
  public function store(StoreJobsRequest $request)
{
    $validated = $request->validated(); // validated data with snake_case

    try {
        // Insert the new job and get its ID
        $id = DB::table('jobs')->insertGetId([
            'organization_id' => $validated['organization_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'location' => $validated['location'],
            'salary' => $validated['salary'] ?? null,
            'employment_type' => $validated['employment_type'],
            'deadline' => $validated['deadline'],
            'status' => $validated['status'] ?? 'enlisted',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fetch the newly created job
        $job = DB::selectOne("
            SELECT j.id, j.organization_id, j.title, j.description, j.location,
                   j.salary, j.employment_type, j.deadline, j.status,
                   o.company_name
            FROM jobs j
            JOIN organizations o ON j.organization_id = o.id
            WHERE j.id = ?
        ", [$id]);

        return response()->json(['data' => $job], 201);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to create job',
            'message' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Update the specified job.
     */
    public function update(UpdateJobsRequest $request, $id)
{
    $validated = $request->validated(); // validated data with snake_case

    // Filter out null values to avoid overwriting with null
    $updateData = array_filter($validated, fn($value) => $value !== null);
    $updateData['updated_at'] = now();

    if (empty($updateData)) {
        return response()->json(['error' => 'No data to update'], 400);
    }

    try {
        $updated = DB::table('jobs')->where('id', $id)->update($updateData);

        if ($updated) {
            // Fetch the updated job
            $job = DB::selectOne("
                SELECT j.id, j.organization_id, j.title, j.description, j.location,
                       j.salary, j.employment_type, j.deadline, j.status,
                       o.company_name
                FROM jobs j
                JOIN organizations o ON j.organization_id = o.id
                WHERE j.id = ?
            ", [$id]);

            return response()->json(['data' => $job], 200);
        }

        return response()->json(['error' => 'Job not found or nothing changed'], 404);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to update job',
            'message' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Remove the specified job.
     */
    public function destroy($id)
    {
        try {
            // Delete the job using raw SQL query
            $deleted = DB::table('jobs')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Job deleted successfully'], 200);
            }

            return response()->json(['error' => 'Job not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete job', 'message' => $e->getMessage()], 500);
        }
    }

    public function apply(Request $request, $jobId)
{
    $user = auth()->user();

    // 1. Get the applicant ID
    $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
    if (!$applicant) {
        return response()->json(['error' => 'You are not an applicant'], 403);
    }

    $applicantId = $applicant->id;

    DB::beginTransaction();
    try {
        // 2. Check if job exists and is 'enlisted'
        $job = DB::selectOne("SELECT * FROM jobs WHERE id = ? AND status = 'enlisted'", [$jobId]);
        if (!$job) {
            return response()->json(['error' => 'Job not found or not available'], 404);
        }

        // 3. Insert into current_jobs
        DB::insert("
            INSERT INTO current_jobs (applicant_id, job_id, assigned_at, status, created_at, updated_at)
            VALUES (?, ?, NOW(), 'in_progress', NOW(), NOW())
        ", [$applicantId, $jobId]);

        // 4. Update jobs table status to 'in_progress'
        DB::update("UPDATE jobs SET status = 'in_progress', updated_at = NOW() WHERE id = ?", [$jobId]);

        DB::commit();

        return response()->json(['message' => 'Job successfully applied and transferred to current jobs']);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['error' => 'Failed to apply for job', 'message' => $e->getMessage()], 500);
    }
}

public function terminate(Request $request, $jobId)
{
    $user = auth()->user();

    // 1. Get the applicant ID
    $applicant = DB::selectOne("SELECT id FROM applicants WHERE user_id = ?", [$user->id]);
    if (!$applicant) {
        return response()->json(['error' => 'You are not an applicant'], 403);
    }

    $applicantId = $applicant->id;

    DB::beginTransaction();
    try {
        // 2. Check if job exists in current_jobs for this applicant
        $currentJob = DB::selectOne("
            SELECT * FROM current_jobs 
            WHERE job_id = ? AND applicant_id = ? 
            LIMIT 1
        ", [$jobId, $applicantId]);

        if (!$currentJob) {
            return response()->json(['error' => 'Job not found or not assigned to you'], 404);
        }

        // 3. Update job status back to 'enlisted'
        DB::update("
            UPDATE jobs 
            SET status = 'enlisted', updated_at = NOW() 
            WHERE id = ?
        ", [$jobId]);

        // 4. Remove from current_jobs
        DB::delete("
            DELETE FROM current_jobs 
            WHERE id = ?
        ", [$currentJob->id]);

        DB::commit();

        return response()->json(['message' => 'Job successfully terminated and returned to enlisted status']);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['error' => 'Failed to terminate job', 'message' => $e->getMessage()], 500);
    }
}

/**
 * Accept/complete a current job
 * 1) Change job status from 'in_progress' to 'completed'
 * 2) Insert into job_completions table
 * 3) Delete entry from current_jobs table
 */
public function acceptJob($jobId)
{
    $user = Auth::user();
    $applicant = Applicants::where('user_id', $user->id)->first();

    if (!$applicant) {
        return redirect()->route('profile.page')->with('error', 'You are not an applicant.');
    }

    // Check if the job exists in current_jobs for this applicant
    $currentJob = DB::table('current_jobs')
                    ->where('applicant_id', $applicant->id)
                    ->where('job_id', $jobId)
                    ->first();

    if (!$currentJob) {
        return redirect()->route('applicant.current-jobs.index')
                         ->with('error', 'Job not found in your current jobs.');
    }

    DB::beginTransaction();

    try {
        // 1) Update job status to 'completed'
        DB::table('jobs')
            ->where('id', $jobId)
            ->update(['status' => 'completed', 'updated_at' => now()]);

        // 2) Insert into job_completions
        DB::table('job_completions')->insert([
            'job_id' => $jobId,
            'applicant_id' => $applicant->id,
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3) Delete from current_jobs
        DB::table('current_jobs')
            ->where('applicant_id', $applicant->id)
            ->where('job_id', $jobId)
            ->delete();

        DB::commit();

        return redirect()->route('applicant.current-jobs.index')
                         ->with('success', 'Job accepted and marked as completed.');
    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->route('applicant.current-jobs.index')
                         ->with('error', 'Failed to accept the job: ' . $e->getMessage());
    }
}


}