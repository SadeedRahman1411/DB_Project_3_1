<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\ApplicationFormsFilter;

class ApplicationFormsController extends Controller
{
    /**
     * List application forms with filtering and pagination.
     */
    public function index(Request $request)
    {
        $filter = new ApplicationFormsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM application_forms WHERE 1=1 $whereSql ORDER BY id ASC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $applications = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM application_forms WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $applications,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific application form.
     */
    public function show($id)
    {
        $application = DB::selectOne("SELECT * FROM application_forms WHERE id = ?", [$id]);

        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        return response()->json(['data' => $application]);
    }

    /**
     * Store a new application form.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jobs_id'      => 'required|exists:jobs,id',
            'applicant_id' => 'required|exists:applicants,id',
        ]);

        try {
            $id = DB::table('application_forms')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $application = DB::selectOne("SELECT * FROM application_forms WHERE id = ?", [$id]);
            return response()->json(['data' => $application], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create application', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update an application form.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'jobs_id'      => 'nullable|exists:jobs,id',
            'applicant_id' => 'nullable|exists:applicants,id',
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('application_forms')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Application not found or nothing changed'], 404);
            }

            $application = DB::selectOne("SELECT * FROM application_forms WHERE id = ?", [$id]);
            return response()->json(['data' => $application]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update application', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete an application form.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('application_forms')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Application deleted successfully']);
            }

            return response()->json(['error' => 'Application not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete application', 'message' => $e->getMessage()], 500);
        }
    }
}
