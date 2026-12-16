<?php

use App\Services\OeeCalculator;

test('it calculates availability, performance, quality and oee', function () {
    $result = (new OeeCalculator)->calculate(480, 60, 25, 900, 873);

    expect($result['operating_minutes'])->toBe(420.0)
        ->and($result['availability'])->toBe(87.5)
        ->and($result['performance'])->toBe(89.29)
        ->and($result['quality'])->toBe(97.0)
        ->and($result['oee'])->toBe(75.78)
        ->and($result['reject_quantity'])->toBe(27)
        ->and($result['status'])->toBe('Good');
});

test('it returns zeros instead of dividing by zero', function () {
    $result = (new OeeCalculator)->calculate(0, 0, 0, 0, 0);

    expect($result['availability'])->toBe(0.0)
        ->and($result['performance'])->toBe(0.0)
        ->and($result['quality'])->toBe(0.0)
        ->and($result['oee'])->toBe(0.0)
        ->and($result['status'])->toBe('Poor');
});

test('downtime longer than the planned time never makes availability negative', function () {
    $result = (new OeeCalculator)->calculate(480, 600, 10, 100, 100);

    expect($result['operating_minutes'])->toBe(0.0)
        ->and($result['availability'])->toBe(0.0)
        ->and($result['oee'])->toBe(0.0);
});

test('it classifies oee against world class benchmarks', function (float $oee, string $status) {
    expect(OeeCalculator::status($oee))->toBe($status);
})->with([
    [85.0, 'World Class'],
    [84.99, 'Good'],
    [70.0, 'Good'],
    [52.08, 'Acceptable'],
    [49.99, 'Poor'],
]);
