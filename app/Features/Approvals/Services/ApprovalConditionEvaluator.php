<?php

namespace App\Features\Approvals\Services;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Shared\Enums\ApprovalConditionOperator;

class ApprovalConditionEvaluator
{
    /**
     * @param  list<array{field?: string, operator?: string, value?: mixed}>|null  $conditions
     */
    public function matches(?array $conditions, ApprovalRequest $request): bool
    {
        if ($conditions === null || $conditions === []) {
            return true;
        }

        foreach ($conditions as $condition) {
            if (! $this->matchesCondition($condition, $request)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{field?: string, operator?: string, value?: mixed}  $condition
     */
    private function matchesCondition(array $condition, ApprovalRequest $request): bool
    {
        $field = $condition['field'] ?? null;
        $operator = ApprovalConditionOperator::tryFrom((string) ($condition['operator'] ?? ''));

        if (! is_string($field) || $field === '' || $operator === null) {
            return false;
        }

        $actual = $this->valueFor($request, $field);
        $expected = $condition['value'] ?? null;

        if ($actual === null || $expected === null) {
            return false;
        }

        if (is_numeric($actual) && is_numeric($expected)) {
            return $this->compareNumbers((float) $actual, (float) $expected, $operator);
        }

        return $operator === ApprovalConditionOperator::Equal
            && (string) $actual === (string) $expected;
    }

    private function valueFor(ApprovalRequest $request, string $field): mixed
    {
        if ($field === 'amount') {
            return $request->amount;
        }

        if ($field === 'department_id') {
            return $request->department_id;
        }

        if ($field === 'request_type') {
            return $request->request_type->value;
        }

        return data_get($request->payload ?? [], $field);
    }

    private function compareNumbers(float $actual, float $expected, ApprovalConditionOperator $operator): bool
    {
        return match ($operator) {
            ApprovalConditionOperator::GreaterThanOrEqual => $actual >= $expected,
            ApprovalConditionOperator::GreaterThan => $actual > $expected,
            ApprovalConditionOperator::LessThanOrEqual => $actual <= $expected,
            ApprovalConditionOperator::LessThan => $actual < $expected,
            ApprovalConditionOperator::Equal => $actual === $expected,
        };
    }
}
