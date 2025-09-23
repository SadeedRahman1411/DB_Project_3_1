<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class ApplicantsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'=> ['eq', 'gt', 'lt', 'gte', 'lte'],
        'userId'=> ['eq','gt','lt','gte','lte'],
        'name'=> ['eq', 'like'],
        'email'=> ['eq', 'like'],
        'address'=> ['eq', 'like'],
        'qualification'=> ['eq', 'like'],
        'skills'=> ['eq', 'like'],
        'resume' => ['eq', 'like'],
        'coverLetter' => ['eq', 'like'],
    ];

    protected $columnMap = [
        'userId' => 'a.user_id',
        'name' => 'u.name',
        'email' => 'u.email',
        'coverLetter' => 'a.cover_letter',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
