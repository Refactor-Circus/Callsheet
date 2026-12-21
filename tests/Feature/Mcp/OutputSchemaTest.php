<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;

it('declares an output schema on every tool', function (): void {
    $missing = collect(CallsheetServer::TOOLS)
        ->reject(function (string $class): bool {
            /** @var Tool $tool */
            $tool = app($class);

            return isset($tool->toArray()['outputSchema']);
        })
        ->values()
        ->all();

    expect(CallsheetServer::TOOLS)->toHaveCount(33)
        ->and($missing)->toBe([]);
});

it('reaches every action from both surfaces, bar the listed exceptions', function (): void {
    expect(parityGaps())->toBe([]);
});
