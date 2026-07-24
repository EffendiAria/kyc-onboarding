<?php

namespace App\Workflow;

use RuntimeException;

/**
 * Deliberately minimal: string equality/inequality against a single
 * dictionary path (e.g. "compliance.status == 'approved'"). No eval(), no
 * general expression language — if a workflow needs more than this, that's
 * a signal to extend this evaluator explicitly, not to reach for eval().
 */
final class ConditionEvaluator
{
    public static function evaluate(?string $condition, WorkflowContext $context): bool
    {
        if ($condition === null || trim($condition) === '') {
            return true;
        }

        if (! preg_match("/^\s*([a-z0-9_.]+)\s*(==|!=)\s*'([^']*)'\s*$/i", $condition, $matches)) {
            throw new RuntimeException("Unsupported condition syntax: {$condition}");
        }

        [, $path, $operator, $expected] = $matches;
        $actual = (string) ($context->get($path) ?? '');

        return $operator === '==' ? $actual === $expected : $actual !== $expected;
    }
}
