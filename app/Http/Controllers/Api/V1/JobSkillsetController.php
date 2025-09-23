<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\JobSkillsetsFilter;

class JobSkillsetsController extends Controller
{
    /**
     * List job skillset entries with filters.
     */
    public function index(Request $request)
    {
        $filter = new JobSkillsetsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM job_skillsets WHERE 1=1 $whereSql ORDER BY created_at DESC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $jobSkillsets = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM job_skillsets WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $jobSkillsets,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific job skillset entry.
     */
    public function show($id)
    {
        $jobSkillset = DB::selectOne("SELECT * FROM job_skillsets WHERE id = ?", [$id]);

        if (!$jobSkillset) {
            return response()->json(['error' => 'Job skillset not found'], 404);
        }

        return response()->json(['data' => $jobSkillset]);
    }

    /**
     * Add a skill to a job.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'job_id'   => 'required|exists:jobs,id',
            'skill_id' => 'required|exists:skills,id',
        ]);

        try {
            $id = DB::table('job_skillsets')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $jobSkillset = DB::selectOne("SELECT * FROM job_skillsets WHERE id = ?", [$id]);
            return response()->json(['data' => $jobSkillset], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to add skill to job', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove a skill from a job.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('job_skillsets')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Skill removed from job successfully']);
            }

            return response()->json(['error' => 'Job skillset entry not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to remove skill from job', 'message' => $e->getMessage()], 500);
        }
    }
}
