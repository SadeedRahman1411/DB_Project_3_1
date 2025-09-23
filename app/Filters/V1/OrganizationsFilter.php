<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class OrganizationsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'          => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'userId'      => ['eq'],
        'name'        => ['eq', 'like'],
        'email'       => ['eq', 'like'],
        'role'        => ['eq'],
        'companyName' => ['eq', 'like'],
        'address'     => ['eq', 'like'],
    ];

    protected $columnMap = [
        'userId' => 'o.user_id',
        'name' => 'u.name',
        'email' => 'u.email',
        'companyName' => 'o.company_name',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
