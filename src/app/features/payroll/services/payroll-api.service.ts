import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';
import { SaleRecord } from '../../../models/sale.model';
import { Employee, MonthlyPayrollAdjustment, MonthlyPayrollReport } from '../models/payroll.model';

export interface PayrollSnapshot {
  month: string;
  commissionRatePercent: number;
  employees: Employee[];
  adjustments: MonthlyPayrollAdjustment[];
  sales: SaleRecord[];
}

@Injectable({ providedIn: 'root' })
export class PayrollApiService {
  private readonly http = inject(HttpClient);

  loadMonth(month: string): Promise<PayrollSnapshot> {
    return firstValueFrom(this.http.get<PayrollSnapshot>('/api/payroll', { ...apiOptions, params: { month } }));
  }

  async updateBaseSalary(employeeId: number, baseSalary: number): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.patch(`/api/payroll/employees/${employeeId}`, { baseSalary }, apiOptions));
  }

  async upsertAdjustment(adjustment: MonthlyPayrollAdjustment): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.put('/api/payroll/adjustments', adjustment, apiOptions));
  }

  async runMonthlyPayroll(month: string, commissionRatePercent: number): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.post('/api/payroll/run', { month, commissionRatePercent }, apiOptions));
  }

  fetchMonthlyReport(month: string): Promise<MonthlyPayrollReport> {
    return firstValueFrom(this.http.get<MonthlyPayrollReport>('/api/payroll/report', { ...apiOptions, params: { month } }));
  }
}
