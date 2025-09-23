<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\JobCompletionsFilter;

class JobCompletionsController extends Controller
{
    public function index(Request $request)
    {
        $filter = new JobCompletionsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM job_completions WHERE 1=1 $whereSql ORDER BY completed_at DESC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $completions = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM job_completions WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $completions,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    public function show($id)
    {
        $completion = DB::selectOne("SELECT * FROM job_completions WHERE id = ?", [$id]);

        if (!$completion) {
            return response()->json(['error' => 'Job completion not found'], 404);
        }

        return response()->json(['data' => $completion]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'applicant_id' => 'required|exists:applicants,id',
            'job_id'       => 'required|exists:jobs,id',
            'completed_at' => 'nullable|date',
        ]);

        try {
            $id = DB::table('job_completions')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $completion = DB::selectOne("SELECT * FROM job_completions WHERE id = ?", [$id]);
            return response()->json(['data' => $completion], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create job completion', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $deleted = DB::table('job_completions')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Job completion deleted successfully']);
            }

            return response()->json(['error' => 'Job completion not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete job completion', 'message' => $e->getMessage()], 500);
        }
    }
}
