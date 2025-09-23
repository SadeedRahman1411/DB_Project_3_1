<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class SkillsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'        => ['eq', 'gt', 'lt', 'gte', 'lte', 'ne'],
        'skillName' => ['eq', 'like'],
    ];

    protected $columnMap = [
        'skillName' => 'skill_name',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
