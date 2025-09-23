<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\JobCartFilter;

class JobCartController extends Controller
{
    /**
     * List job cart entries with filters.
     */
    public function index(Request $request)
    {
        $filter = new JobCartFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM job_carts WHERE 1=1 $whereSql ORDER BY created_at DESC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $jobCarts = DB::select($sql, $bindings);

        // Total count
        $totalCountSql = "SELECT COUNT(*) as total FROM job_carts WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $jobCarts,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific job cart entry.
     */
    public function show($id)
    {
        $jobCart = DB::selectOne("SELECT * FROM job_carts WHERE id = ?", [$id]);

        if (!$jobCart) {
            return response()->json(['error' => 'Job cart entry not found'], 404);
        }

        return response()->json(['data' => $jobCart]);
    }

    /**
     * Add a job to the cart.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jobs_id'      => 'required|exists:jobs,id',
            'applicant_id' => 'required|exists:applicants,id',
        ]);

        try {
            $id = DB::table('job_carts')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $jobCart = DB::selectOne("SELECT * FROM job_carts WHERE id = ?", [$id]);
            return response()->json(['data' => $jobCart], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to add job to cart', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove a job from the cart.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('job_carts')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Job removed from cart successfully']);
            }

            return response()->json(['error' => 'Job cart entry not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to remove job from cart', 'message' => $e->getMessage()], 500);
        }
    }
}
