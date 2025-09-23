<?php

namespace App\Filters;

use Illuminate\Http\Request;

class ApiFilter
{
    protected $safeParms = [];
    protected $columnMap = [];
    protected $operatorMap = [
        'eq'    => '=',
        'like'  => 'LIKE',
        'gt'    => '>',
        'lt'    => '<',
        'gte'   => '>=',
        'lte'   => '<=',
        'in'    => 'IN',
        'nin'   => 'NOT IN',
        'ne'    => '!=',
        'nlike' => 'NOT LIKE',
    ];

    // Fixed: declare bindings to avoid undefined property
    protected $bindings = [];

    /**
     * Transform the request query parameters into raw SQL WHERE clauses.
     *
     * @param Request $request
     * @return string
     */
    public function transform(Request $request): string
    {
        $clauses = [];
        $this->bindings = [];

        foreach ($this->safeParms as $param => $operators) {
            $query = $request->query($param);

            if (!isset($query)) {
                continue; // skip if parameter not present
            }

            $column = $this->columnMap[$param] ?? $param;

            foreach ($operators as $operator) {
                if (isset($query[$operator])) {
                    $dbOperator = $this->operatorMap[$operator];
                    $value = $query[$operator];

                    if ($dbOperator === 'LIKE' || $dbOperator === 'NOT LIKE') {
                        $clauses[] = "$column $dbOperator ?";
                        $this->bindings[] = "%$value%";
                    } elseif ($dbOperator === 'IN' || $dbOperator === 'NOT IN') {
                        $placeholders = implode(',', array_fill(0, count($value), '?'));
                        $clauses[] = "$column $dbOperator ($placeholders)";
                        $this->bindings = array_merge($this->bindings, $value);
                    } else {
                        $clauses[] = "$column $dbOperator ?";
                        $this->bindings[] = $value;
                    }
                }
            }
        }

        return $clauses ? ' AND ' . implode(' AND ', $clauses) : '';
    }

    /**
     * Get the prepared statement bindings.
     *
     * @return array
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }
}
