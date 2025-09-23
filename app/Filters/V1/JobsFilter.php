<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class JobsFilter extends ApiFilter
{
    // Allowed filterable parameters and operators
    protected $safeParms = [
        'id'             => ['eq', 'gt', 'lt', 'gte', 'lte','ne'],
        'organizationId' => ['eq'],
        'jobTitle'       => ['eq', 'like'],
        'companyName'    => ['like'],
        'description'    => ['eq', 'like'],
        'location'       => ['eq', 'like'],
        'jobType'        => ['eq'],
        'salary'         => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'deadline'       => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'postedAt'       => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'status'         => ['eq','ne'],
    ];

    // Map API parameters → DB columns
    protected $columnMap = [
         'id'             => 'j.id', // Prefix job table to avoid ambiguity
        'organizationId' => 'j.organization_id',
        'jobTitle'       => 'j.title',
        'jobType'        => 'j.employment_type',
        'postedAt'       => 'j.posted_at',
        'companyName'    => 'o.company_name', // organization table column
    ];

    /**
     * Build the WHERE clause for raw SQL.
     *
     * @param Request $request
     * @return string
     */
    public function getWhereClause(Request $request): string
    {
        return $this->transform($request); // Uses ApiFilter::transform
    }

    /**
     * Get the parameter bindings for prepared statement
     *
     * @return array
     */
    
}
