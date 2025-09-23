<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class OrganizationContactsFilter extends ApiFilter
{
    protected $safeParms = [
        'id'             => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'organizationId' => ['eq'],
        'type'           => ['eq'],
        'value'          => ['eq', 'like'],
    ];

    protected $columnMap = [
        'organizationId' => 'organization_id',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
