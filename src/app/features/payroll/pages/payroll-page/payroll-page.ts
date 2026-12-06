import { CurrencyPipe } from '@angular/common';
import { Component, computed, effect, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Auth } from '../../../../core/auth/auth';
import { normalizeHttpError } from '../../../../core/http/api-error';
import { SaleRecord } from '../../../../models/sale.model';
import { Feedback } from '../../../../shared/services/feedback';
import {
  CommissionPolicy,
  Employee,
  MonthlyPayrollAdjustment,
  MonthlyPayrollReport,
} from '../../models/payroll.model';
import { PayrollApiService } from '../../services/payroll-api.service';
import { PayrollCalculationService } from '../../services/payroll-calculation.service';

@Component({
  selector: 'app-payroll-page',
  imports: [FormsModule, CurrencyPipe],
  templateUrl: './payroll-page.html',
  styleUrl: './payroll-page.css',
})
export class PayrollPage {
  private readonly auth = inject(Auth);
  private readonly payrollApi = inject(PayrollApiService);
  private readonly feedback = inject(Feedback);

  private requestId = 0;
  readonly selectedMonth = signal(new Date().toISOString().slice(0, 7));
  readonly commissionRatePercent = signal(5);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly errorMessage = signal<string | null>(null);

  readonly canEdit = computed(
    () => this.auth.currentRole() === 'admin' || this.auth.currentRole() === 'accountant',
  );

  readonly employees = signal<Employee[]>([]);
  readonly adjustments = signal<MonthlyPayrollAdjustment[]>([]);
  readonly sales = signal<SaleRecord[]>([]);

  readonly policy = computed<CommissionPolicy>(() => ({
    rate: Math.max(0, Math.min(100, Number(this.commissionRatePercent()) || 0)) / 100,
    basis: 'sale-total-after-discount',
  }));

  readonly report = computed<MonthlyPayrollReport>(() =>
    this.payroll.createReport(
      this.employees(),
      this.selectedMonth(),
      this.adjustments(),
      this.sales(),
      this.policy(),
    ),
  );
  readonly rows = computed(() => this.report().employees);
  readonly totals = computed(() => this.report().totals);

  constructor(private readonly payroll: PayrollCalculationService) {
    effect(() => {
      const month = this.selectedMonth();
      const role = this.auth.currentRole();
      if (role === 'admin' || role === 'accountant') {
        void this.loadMonth(month);
      } else {
        this.requestId++;
        this.loading.set(false);
        this.employees.set([]);
        this.adjustments.set([]);
        this.sales.set([]);
        if (role !== null) {
          this.errorMessage.set('Only accountants or admins can view or modify payroll.');
        }
      }
    });
  }

  async loadMonth(month = this.selectedMonth()): Promise<void> {
    const request = ++this.requestId;
    const account = this.auth.currentUser();
    this.loading.set(true);
    this.employees.set([]);
    this.adjustments.set([]);
    this.sales.set([]);
    this.errorMessage.set(null);
    try {
      const snapshot = await this.payrollApi.loadMonth(month);
      if (request !== this.requestId || account !== this.auth.currentUser()) return;
      this.employees.set(snapshot.employees);
      this.adjustments.set(snapshot.adjustments);
      this.sales.set(snapshot.sales);
      this.commissionRatePercent.set(snapshot.commissionRatePercent);
    } catch (err) {
      if (request !== this.requestId || account !== this.auth.currentUser()) return;
      const normalized = normalizeHttpError(err);
      this.errorMessage.set(normalized.message);
      this.feedback.error(normalized.message);
    } finally {
      if (request === this.requestId) this.loading.set(false);
    }
  }

  async updateEmployee(id: number, rawValue: number): Promise<void> {
    await this.save(() => this.payrollApi.updateBaseSalary(id, rawValue));
  }

  async updateAdjustment(id: number, field: "allowances" | "deductions", rawValue: number): Promise<void> {
    const month = this.selectedMonth();
    const current = this.adjustments().find(item => item.employeeId === id && item.month === month);
    const adjustment = { employeeId: id, month, allowances: 0, deductions: 0, ...current, [field]: rawValue };
    await this.save(() => this.payrollApi.upsertAdjustment(adjustment));
  }

  private async save(action: () => Promise<void>, message?: string): Promise<void> {
    if (!this.canEdit() || this.saving() || this.loading()) return;
    const account = this.auth.currentUser();
    this.saving.set(true);
    this.errorMessage.set(null);
    try {
      await action();
      if (this.auth.currentUser() !== account) return;
      await this.loadMonth();
      if (message && !this.errorMessage()) this.feedback.success(message);
    } catch (error) {
      if (this.auth.currentUser() !== account) return;
      const normalized = normalizeHttpError(error);
      this.errorMessage.set(normalized.message);
      this.feedback.error(normalized.message);
    } finally {
      this.saving.set(false);
    }
  }

  async runPayroll(): Promise<void> {
    const month = this.selectedMonth();
    await this.save(() => this.payrollApi.runMonthlyPayroll(month, this.commissionRatePercent()), "Payroll saved for " + month + ".");
  }

  async exportJson(): Promise<void> {
    if (!this.canEdit()) return;
    const account = this.auth.currentUser();
    let report: MonthlyPayrollReport;
    try {
      report = await this.payrollApi.fetchMonthlyReport(this.selectedMonth());
    } catch (err) {
      this.errorMessage.set(normalizeHttpError(err).message);
      return;
    }
    if (this.auth.currentUser() !== account) return;
    const blob = new Blob([JSON.stringify(report, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `fitmarket-payroll-${report.month}.json`;
    link.click();
    URL.revokeObjectURL(url);
    this.feedback.success(`Exported payroll JSON for ${report.month}.`);
  }
}
