<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class ApplicantSkillsetsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'          => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'applicantId' => ['eq'], // foreign key → applicants.id
        'skillId'     => ['eq'], // foreign key → skills.id
        'createdAt'   => ['eq', 'gt', 'lt', 'gte', 'lte'],
    ];

    protected $columnMap = [
        'applicantId' => 'applicant_id',
        'skillId'     => 'skill_id',
        'createdAt'   => 'created_at',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
