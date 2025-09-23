<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\CurrentJobsFilter;

class CurrentJobsController extends Controller
{
    /**
     * List current jobs with filtering and pagination.
     */
    public function index(Request $request)
    {
        $filter = new CurrentJobsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM current_jobs WHERE 1=1 $whereSql ORDER BY assigned_at DESC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $currentJobs = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM current_jobs WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $currentJobs,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific current job.
     */
    public function show($id)
    {
        $job = DB::selectOne("SELECT * FROM current_jobs WHERE id = ?", [$id]);

        if (!$job) {
            return response()->json(['error' => 'Current job not found'], 404);
        }

        return response()->json(['data' => $job]);
    }

    /**
     * Assign a job to an applicant.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'applicant_id' => 'required|exists:applicants,id',
            'job_id'       => 'required|exists:jobs,id',
            'status'       => 'nullable|string',
            'assigned_at'  => 'nullable|date',
        ]);

        $validated['assigned_at'] = $validated['assigned_at'] ?? now();
        $validated['status'] = $validated['status'] ?? 'in_progress';

        try {
            $id = DB::table('current_jobs')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $currentJob = DB::selectOne("SELECT * FROM current_jobs WHERE id = ?", [$id]);
            return response()->json(['data' => $currentJob], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to assign job', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update current job status or assigned_at.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'status'      => 'nullable|string',
            'assigned_at' => 'nullable|date',
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('current_jobs')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Current job not found or nothing changed'], 404);
            }

            $currentJob = DB::selectOne("SELECT * FROM current_jobs WHERE id = ?", [$id]);
            return response()->json(['data' => $currentJob]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update job', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove a current job (e.g., mark as completed or delete assignment).
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('current_jobs')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Current job removed successfully']);
            }

            return response()->json(['error' => 'Current job not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to remove job', 'message' => $e->getMessage()], 500);
        }
    }
}
