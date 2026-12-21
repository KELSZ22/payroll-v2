<?php

use App\Features\Payroll\Services\PayrollCalculator;
use App\Shared\Support\Money;

test('hourly payroll calculates regular pay overtime earnings and deductions exactly', function () {
    $totals = (new PayrollCalculator)->calculate([
        ['regular_minutes' => 480, 'overtime_minutes' => 60, 'hourly_rate_minor' => 12345, 'overtime_multiplier_bps' => 12500],
    ], [['kind' => 'earning', 'amount_minor' => 100], ['kind' => 'deduction', 'amount_minor' => 1000]]);
    expect($totals)->toBe(['regular_minor' => 98760, 'overtime_minor' => 15431, 'earnings_minor' => 100,
        'gross_minor' => 114291, 'deductions_minor' => 1000, 'net_minor' => 113291]);
});

test('rounding is half up for each day and each pay component', function () {
    $day = ['regular_minutes' => 1, 'overtime_minutes' => 1, 'hourly_rate_minor' => 30, 'overtime_multiplier_bps' => 10000];
    expect((new PayrollCalculator)->calculate([$day, $day]))->toMatchArray(['regular_minor' => 2, 'overtime_minor' => 2, 'gross_minor' => 4]);
});

test('the largest supported daily inputs calculate using integer arithmetic', function () {
    $totals = (new PayrollCalculator)->calculate([
        ['regular_minutes' => 1380, 'overtime_minutes' => 60, 'hourly_rate_minor' => 10000000, 'overtime_multiplier_bps' => 50000],
    ]);
    expect($totals['gross_minor'])->toBe(280000000);
});

test('payroll rejects unsupported time rates and multipliers', function (array $overrides) {
    $day = array_replace(['regular_minutes' => 480, 'overtime_minutes' => 0, 'hourly_rate_minor' => 10000, 'overtime_multiplier_bps' => 12500], $overrides);
    expect(fn () => (new PayrollCalculator)->calculate([$day]))->toThrow(InvalidArgumentException::class);
})->with([
    'negative time' => [['regular_minutes' => -1]],
    'over 24 hours' => [['regular_minutes' => 1440, 'overtime_minutes' => 1]],
    'zero hourly rate' => [['hourly_rate_minor' => 0]],
    'excessive hourly rate' => [['hourly_rate_minor' => 10000001]],
    'multiplier below one' => [['overtime_multiplier_bps' => 9999]],
    'multiplier above five' => [['overtime_multiplier_bps' => 50001]],
]);

test('deductions cannot create negative net pay', function () {
    expect(fn () => (new PayrollCalculator)->calculate([], [['kind' => 'deduction', 'amount_minor' => 1]]))->toThrow(InvalidArgumentException::class, 'Deductions cannot exceed gross pay.');
});

test('money parses decimal strings without floating point conversion', function (string $amount, int $minor, string $formatted) {
    expect(Money::minor($amount))->toBe($minor);
    expect(Money::decimal($minor))->toBe($formatted);
})->with([['0.01', 1, '0.01'], ['12.3', 1230, '12.30'], ['99999999.99', 9999999999, '99999999.99'], ['1', 100, '1.00']]);

test('money rejects ambiguous or overprecise amounts', function (string $amount) {
    expect(fn () => Money::minor($amount))->toThrow(InvalidArgumentException::class);
})->with(['1e3', '12.345', '-1', '1,000.00', 'NaN']);
