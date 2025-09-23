<?php

namespace App\Filters\V1;

use App\Filters\ApiFilter;
use Illuminate\Http\Request;

class ApplicantContactsFilter extends ApiFilter
{
    // Allowed filterable parameters
    protected $safeParms = [
        'id'           => ['eq', 'gt', 'lt', 'gte', 'lte'],
        'applicantId'  => ['eq'],
        'type'         => ['eq', 'like'],
        'value'        => ['eq', 'like'],
    ];

    // Map API parameters → DB columns
    protected $columnMap = [
        'applicantId' => 'applicant_id',
    ];

    public function getWhereClause(Request $request): string
    {
        return $this->transform($request);
    }
}
