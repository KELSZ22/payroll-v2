<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Analytics\Models\PayrollAnomalyReview;
use App\Features\Analytics\Models\PayrollAnomalyScan;
use App\Features\Analytics\Services\PayrollAnomalyDetector;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

test('anomaly scans save explainable flags without changing payroll status or amounts', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'calculated']);
    insightEntry($run, ['day' => ['regular_minutes' => 300, 'overtime_minutes' => 180], 'adjustments' => [['kind' => 'deduction', 'amount_minor' => 60000]]]);
    $before = $run->refresh()->only(['status', 'gross_minor', 'deductions_minor', 'net_minor']);
    $this->actingAs($admin)->post(route('analytics.anomalies.store', $run), ['findings' => []])->assertRedirect()->assertSessionHasNoErrors();
    $scan = PayrollAnomalyScan::query()->firstOrFail();
    expect(array_column($scan->findings, 'code'))->toContain('high_overtime', 'high_deductions');
    expect($run->refresh()->only(array_keys($before)))->toBe($before);
    $this->get(route('analytics.anomalies.index', $run))->assertOk()->assertInertia(fn (Assert $page) => $page->has('scans.data', 1));
    $this->assertDatabaseHas('audit_logs', ['action' => 'payroll.anomaly_scanned', 'auditable_id' => $scan->id]);
});

test('normal payroll does not produce ratio findings at exact thresholds', function () {
    $run = PayrollRun::factory()->create(['status' => 'calculated']);
    insightEntry($run, ['day' => ['regular_minutes' => 360, 'overtime_minutes' => 120], 'adjustments' => [['kind' => 'deduction', 'amount_minor' => 42500]]]);
    expect(app(PayrollAnomalyDetector::class)->detect($run->refresh()))->toBe([]);
});

test('anomalies report unsupported snapshots mismatched totals and duplicate attendance references', function () {
    $run = PayrollRun::factory()->create(['status' => 'calculated']);
    $first = insightEntry($run);
    insightEntry($run);
    PayrollEntry::query()->whereKey($first->id)->update(['net_minor' => 1]);
    $codes = array_column(app(PayrollAnomalyDetector::class)->detect($run->refresh()), 'code');
    expect($codes)->toContain('calculation_mismatch', 'duplicate_attendance');
    $other = PayrollRun::factory()->create(['status' => 'calculated']);
    PayrollEntry::factory()->create(['payroll_run_id' => $other->id, 'snapshot' => ['version' => 'unsupported']]);
    expect(array_column(app(PayrollAnomalyDetector::class)->detect($other), 'code'))->toContain('unreplayable_snapshot');
});

test('net change findings compare only a preceding released run of equal duration department and currency', function () {
    $this->freezeTime();
    $prior = PayrollRun::factory()->create(['status' => 'released', 'period_start' => '2026-01-01', 'period_end' => '2026-01-01']);
    $old = insightEntry($prior);
    $current = PayrollRun::factory()->create(['status' => 'calculated', 'department_id' => $prior->department_id, 'period_start' => '2026-02-01', 'period_end' => '2026-02-01']);
    insightEntry($current, ['day' => ['hourly_rate_minor' => 12000]], $old->employee);
    $findings = app(PayrollAnomalyDetector::class)->detect($current->refresh());
    expect(array_column($findings, 'code'))->toContain('net_pay_change');
    expect(collect($findings)->firstWhere('code', 'net_pay_change')['baseline_run_id'])->toBe($prior->id);
    $prior->update(['currency' => 'PHP']);
    expect(array_column(app(PayrollAnomalyDetector::class)->detect($current), 'code'))->not->toContain('net_pay_change');
});

test('anomaly reviews require a real finding and explanation and cannot be overwritten', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'calculated']);
    insightEntry($run, ['adjustments' => [['kind' => 'deduction', 'amount_minor' => 80000]]]);
    $this->actingAs($admin)->post(route('analytics.anomalies.store', $run))->assertRedirect()->assertSessionHasNoErrors();
    $scan = PayrollAnomalyScan::query()->firstOrFail();
    $key = $scan->findings[0]['key'];
    $this->post(route('analytics.anomalies.review', $scan), ['finding_key' => $key, 'decision' => 'dismissed'])->assertSessionHasErrors('note');
    $this->post(route('analytics.anomalies.review', $scan), ['finding_key' => 'fake', 'decision' => 'dismissed', 'note' => 'Not a finding'])->assertSessionHasErrors('finding_key');
    $payload = ['finding_key' => $key, 'decision' => 'acknowledged', 'note' => 'Investigating the authorized deductions.'];
    $this->post(route('analytics.anomalies.review', $scan), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('analytics.anomalies.review', $scan), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('analytics.anomalies.review', $scan), [...$payload, 'decision' => 'dismissed'])->assertSessionHasErrors('review');
    $this->assertDatabaseCount('payroll_anomaly_reviews', 1);
    expect(fn () => PayrollAnomalyReview::query()->firstOrFail()->update(['note' => 'Changed']))->toThrow(RuntimeException::class);
    expect($run->refresh()->status)->toBe('calculated');
});

test('read only auditors cannot scan or review and departmental scopes prevent direct access', function () {
    seedAccessControl();
    $scan = PayrollAnomalyScan::factory()->create();
    $auditor = userWithRole(SystemRole::Auditor->value);
    $this->actingAs($auditor)->get(route('analytics.anomalies.index', $scan->run))->assertOk();
    $this->post(route('analytics.anomalies.store', $scan->run))->assertForbidden();
    $this->post(route('analytics.anomalies.review', $scan), [])->assertForbidden();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $this->actingAs($actor)->get(route('analytics.anomalies.index', $scan->run))->assertForbidden();
    $this->post(route('analytics.anomalies.store', $scan->run))->assertForbidden();
    $this->post(route('analytics.anomalies.review', $scan), [])->assertForbidden();
});
