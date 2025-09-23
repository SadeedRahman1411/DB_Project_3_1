<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class JobSkillsetsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'     => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'jobId'  => ['eq'], // foreign key → jobs.id
        'skillId'=> ['eq'], // foreign key → skills.id
    ];

    protected $columnMap = [
        'jobId'   => 'job_id',
        'skillId' => 'skill_id',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
