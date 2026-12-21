import type { PayslipSnapshot } from '@/types/payroll';

export type InsightRun = {
    id: number;
    name: string;
    currency: string;
    status: string;
    department?: { name: string };
    calculation_version: string | null;
    period_start: string;
    period_end: string;
    gross_minor: number;
    deductions_minor: number;
    net_minor: number;
};
export type InsightTotals = {
    gross_minor: number;
    deductions_minor: number;
    net_minor: number;
};
export type Scenario = {
    id: number;
    name: string;
    version: string;
    created_at: string;
    run: Pick<InsightRun, 'id' | 'name' | 'currency'>;
    inputs: {
        headcount_delta: number;
        rate_change_percent: number;
        overtime_change_percent: number;
    };
    result: {
        currency: string;
        baseline_headcount: number;
        projected_headcount: number;
        baseline: InsightTotals;
        projected: InsightTotals;
        net_delta_minor: number;
        assumptions: string[];
    };
};
export type ReplayEntry = InsightTotals & {
    id: number;
    employee_id: number;
    employee: {
        first_name?: string;
        last_name?: string;
        employee_number?: string;
    };
    snapshot: Partial<PayslipSnapshot>;
    replay: {
        supported: boolean;
        matches: boolean;
        error: string | null;
        totals: InsightTotals | null;
    };
    comparison_net_minor: number | null;
    net_delta_minor: number | null;
};
export type AnomalyFinding = {
    key: string;
    entry_id: number;
    employee_id: number;
    employee: { first_name?: string; last_name?: string };
    code: string;
    severity: string;
    message: string;
    baseline_run_id: number | null;
};
export type AnomalyReview = {
    id: number;
    finding_key: string;
    decision: string;
    note: string;
    created_at: string;
};
export type AnomalyScan = {
    id: number;
    version: string;
    created_at: string;
    findings: AnomalyFinding[];
    reviews: AnomalyReview[];
    rules: Record<string, string | number>;
};
