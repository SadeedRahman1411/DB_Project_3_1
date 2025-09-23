<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class WorkSubmitsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'          => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'applicantId' => ['eq'], // foreign key → applicants.id
        'jobId'       => ['eq'], // foreign key → jobs.id
        'rating'      => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'createdAt'   => ['eq', 'gt', 'lt', 'gte', 'lte'],
    ];

    protected $columnMap = [
        'applicantId' => 'applicant_id',
        'jobId'       => 'job_id',
        'createdAt'   => 'created_at',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
