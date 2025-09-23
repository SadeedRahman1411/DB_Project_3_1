<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class ApplicationFormsFilter extends ApiFilter
{
    // Allowed filterable parameters
    protected $safeParms = [
        'id'          => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'jobsId'      => ['eq'],       // foreign key → jobs.id
        'applicantId' => ['eq'],       // foreign key → applicants.id
        'createdAt'   => ['eq', 'gt', 'lt', 'gte', 'lte'],
    ];

    // Map API parameters → DB columns
    protected $columnMap = [
        'jobsId'      => 'jobs_id',
        'applicantId' => 'applicant_id',
        'createdAt'   => 'created_at',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
