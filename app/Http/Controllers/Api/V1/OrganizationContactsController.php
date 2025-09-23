<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Filters\V1\OrganizationContactsFilter;

class OrganizationContactsController extends Controller
{
    /**
     * List organization contacts with raw SQL.
     */
    public function index(Request $request)
    {
        $filter = new OrganizationContactsFilter();
        $whereSql = $filter->getWhereClause($request);
        $bindings = $filter->getBindings();

        $sql = "SELECT * FROM organization_contacts WHERE 1=1 $whereSql ORDER BY id ASC";

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = (int) $request->query('page', 1);
        $offset = ($page - 1) * $perPage;

        $sql .= " LIMIT ? OFFSET ?";
        $bindings[] = $perPage;
        $bindings[] = $offset;

        $contacts = DB::select($sql, $bindings);

        // Total count for pagination
        $totalCountSql = "SELECT COUNT(*) as total FROM organization_contacts WHERE 1=1 $whereSql";
        $totalCount = DB::selectOne($totalCountSql, $filter->getBindings())->total;

        return response()->json([
            'data' => $contacts,
            'meta' => [
                'total' => $totalCount,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($totalCount / $perPage),
            ],
        ]);
    }

    /**
     * Show a specific contact.
     */
    public function show($id)
    {
        $contact = DB::selectOne("SELECT * FROM organization_contacts WHERE id = ?", [$id]);

        if (!$contact) {
            return response()->json(['error' => 'Contact not found'], 404);
        }

        return response()->json(['data' => $contact]);
    }

    /**
     * Store a new contact.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'type'            => 'required|in:phone,email,website',
            'value'           => 'required|string',
        ]);

        try {
            $id = DB::table('organization_contacts')->insertGetId(array_merge($validated, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $contact = DB::selectOne("SELECT * FROM organization_contacts WHERE id = ?", [$id]);
            return response()->json(['data' => $contact], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create contact', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update a contact.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'type'  => 'nullable|in:phone,email,website',
            'value' => 'nullable|string',
        ]);

        if (empty($validated)) {
            return response()->json(['error' => 'No fields to update'], 400);
        }

        $validated['updated_at'] = now();

        try {
            $updated = DB::table('organization_contacts')->where('id', $id)->update($validated);

            if (!$updated) {
                return response()->json(['error' => 'Contact not found or nothing changed'], 404);
            }

            $contact = DB::selectOne("SELECT * FROM organization_contacts WHERE id = ?", [$id]);
            return response()->json(['data' => $contact]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update contact', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a contact.
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('organization_contacts')->where('id', $id)->delete();

            if ($deleted) {
                return response()->json(['message' => 'Contact deleted successfully']);
            }

            return response()->json(['error' => 'Contact not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete contact', 'message' => $e->getMessage()], 500);
        }
    }
}
