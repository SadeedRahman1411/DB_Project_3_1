<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\ApplicantSkillsetsFilter;

class ApplicantSkillsetsController extends Controller
{
    /**
     * List applicant skillsets with filtering and pagination.
     */
    public function index(Request $request)
    {
        $filter = new ApplicantSkillsetsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM applicant_skillsets WHERE 1=1 $whereSql ORDER BY id ASC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $skillsets = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM applicant_skillsets WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $skillsets,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific applicant skillset.
     */
    public function show($id)
    {
        $skillset = DB::selectOne("SELECT * FROM applicant_skillsets WHERE id = ?", [$id]);

        if (!$skillset) {
            return response()->json(['error' => 'Applicant skillset not found'], 404);
        }

        return response()->json(['data' => $skillset]);
    }

    /**
     * Store a new applicant skillset.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'applicant_id' => 'required|exists:applicants,id',
            'skill_id'     => 'required|exists:skills,id',
        ]);

        try {
            $id = DB::table('applicant_skillsets')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $skillset = DB::selectOne("SELECT * FROM applicant_skillsets WHERE id = ?", [$id]);
            return response()->json(['data' => $skillset], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create skillset', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update an applicant skillset.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'applicant_id' => 'nullable|exists:applicants,id',
            'skill_id'     => 'nullable|exists:skills,id',
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('applicant_skillsets')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Skillset not found or nothing changed'], 404);
            }

            $skillset = DB::selectOne("SELECT * FROM applicant_skillsets WHERE id = ?", [$id]);
            return response()->json(['data' => $skillset]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update skillset', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete an applicant skillset.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('applicant_skillsets')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Skillset deleted successfully']);
            }

            return response()->json(['error' => 'Skillset not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete skillset', 'message' => $e->getMessage()], 500);
        }
    }
}
