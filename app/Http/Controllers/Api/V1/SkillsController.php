<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\SkillsFilter;

class SkillsController extends Controller
{
    /**
     * Display a listing of skills using raw SQL.
     */
    public function index(Request $request)
    {
        $filter = new SkillsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM skills WHERE 1=1 $whereSql ORDER BY id ASC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $skills = DB::select($sql, $bindings);

        // Total count for pagination
        $totalCountSql = "SELECT COUNT(*) as total FROM skills WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $skills,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific skill.
     */
    public function show($id)
    {
        $skill = DB::selectOne("SELECT * FROM skills WHERE id = ?", [$id]);

        if (!$skill) {
            return response()->json(['error' => 'Skill not found'], 404);
        }

        return response()->json(['data' => $skill]);
    }

    /**
     * Store a new skill.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'skill_name' => 'required|string|unique:skills,skill_name',
        ]);

        try {
            $id = DB::table('skills')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $skill = DB::selectOne("SELECT * FROM skills WHERE id = ?", [$id]);
            return response()->json(['data' => $skill], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create skill', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update a skill.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'skill_name' => 'required|string|unique:skills,skill_name,' . $id,
        ]);

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('skills')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Skill not found or nothing changed'], 404);
            }

            $skill = DB::selectOne("SELECT * FROM skills WHERE id = ?", [$id]);
            return response()->json(['data' => $skill]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update skill', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a skill.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('skills')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Skill deleted successfully']);
            }

            return response()->json(['error' => 'Skill not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete skill', 'message' => $e->getMessage()], 500);
        }
    }
}
