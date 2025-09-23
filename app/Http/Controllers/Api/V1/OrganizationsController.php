<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\OrganizationsFilter;

class OrganizationsController extends Controller
{
    /**
     * Display a listing of organizations using raw SQL.
     */
    public function index(Request $request)
    {
        $filter = new OrganizationsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        // Base SQL query
        $sql = "
            SELECT o.id, o.user_id, o.company_name, o.address,
                   u.name, u.email, u.role, u.profile_picture
            FROM organizations o
            JOIN users u ON o.user_id = u.id
            WHERE 1=1 $whereSql
            ORDER BY o.id ASC
        ";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $organizations = DB::select($sql, $bindings);

        $result = [];
        foreach ($organizations as $org) {
            $data = [
                'id' => $org->id,
                'userId' => $org->user_id,
                'companyName' => $org->company_name,
                'address' => $org->address,
                'name' => $org->name,
                'email' => $org->email,
                'role' => $org->role,
                'profilePicture' => $org->profile_picture,
            ];

            // Optional eager loads
            if ($request->query('includeOrganizationContacts')) {
                $contacts = DB::select("
                    SELECT id, organization_id, type, value
                    FROM organization_contacts
                    WHERE organization_id = ?
                    ".($request->has('type.eq') ? "AND type = ?" : ""),
                    $request->has('type.eq') ? [$org->id, $request->query('type')['eq']] : [$org->id]
                );
                $data['contacts'] = $contacts;
            }

            if ($request->query('includeEnlistedJobs')) {
                $jobs = DB::select("
                    SELECT j.id, j.organization_id, j.title, j.description, j.location,
                           j.salary, j.employment_type, j.deadline, j.status
                    FROM jobs j
                    WHERE j.organization_id = ?
                ", [$org->id]);

                // Include job skillsets
                foreach ($jobs as &$job) {
                    $skills = DB::select("
                        SELECT js.id, js.job_id, js.skill_id, s.skill_name
                        FROM job_skillsets js
                        JOIN skills s ON js.skill_id = s.id
                        WHERE js.job_id = ?
                    ", [$job->id]);
                    $job->jobSkillsets = $skills;
                }

                $data['jobs'] = $jobs;
            }

            $result[] = $data;
        }

        // Total count for pagination
        $totalCountSql = "
            SELECT COUNT(*) as total
            FROM organizations o
            JOIN users u ON o.user_id = u.id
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
     * Store a newly created organization.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'company_name' => 'required|string',
            'address' => 'required|string',
        ]);

        try {
            $id = DB::table('organizations')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $organization = DB::selectOne("
                SELECT o.id, o.user_id, o.company_name, o.address,
                       u.name, u.email, u.role, u.profile_picture
                FROM organizations o
                JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
            ", [$id]);

            return response()->json(['data' => $organization], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create organization', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Show a specific organization.
     */
    public function show($id)
    {
        $org = DB::selectOne("
            SELECT o.id, o.user_id, o.company_name, o.address,
                   u.name, u.email, u.role, u.profile_picture
            FROM organizations o
            JOIN users u ON o.user_id = u.id
            WHERE o.id = ?
        ", [$id]);

        if (!$org) {
            return response()->json(['error' => 'Organization not found'], 404);
        }

        return response()->json(['data' => $org]);
    }

    /**
     * Update a specific organization.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'company_name' => 'nullable|string',
            'address' => 'nullable|string',
            'name' => 'nullable|string', // update related user name
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $updateData = [];
        if (isset($validated['company_name'])) {
            $updateData['company_name'] = $validated['company_name'];
        }
        if (isset($validated['address'])) {
            $updateData['address'] = $validated['address'];
        }
        $updateData['updated_at'] = now();

        try {
            $updated = DB::table('organizations')->where('id', $id)->update($updateData);

            // Update related user name if provided
            if (isset($validated['name'])) {
                DB::table('users')
                    ->where('id', DB::table('organizations')->where('id', $id)->value('user_id'))
                    ->update(['name' => $validated['name']]);
            }

            $organization = DB::selectOne("
                SELECT o.id, o.user_id, o.company_name, o.address,
                       u.name, u.email, u.role, u.profile_picture
                FROM organizations o
                JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
            ", [$id]);

            return response()->json(['data' => $organization]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update organization', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a specific organization.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('organizations')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Organization deleted successfully']);
            }

            return response()->json(['error' => 'Organization not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete organization', 'message' => $e->getMessage()], 500);
        }
    }
}
