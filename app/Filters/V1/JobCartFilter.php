<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class JobCartFilter extends ApiFilter
{
    protected $safeParms = [
        'id'          => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'jobsId'      => ['eq'],      // foreign key → jobs.id
        'applicantId' => ['eq'],      // foreign key → applicants.id
    ];

    protected $columnMap = [
        'jobsId'      => 'jobs_id',
        'applicantId' => 'applicant_id',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
