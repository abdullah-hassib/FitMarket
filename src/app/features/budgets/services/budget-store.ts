import { PerformanceMetrics } from '../../../core/performance/performance-metrics';
import { computed, inject, Injectable, signal } from '@angular/core';
import { HttpClient, HttpErrorResponse, HttpParams } from '@angular/common/http';
import { firstValueFrom, forkJoin } from 'rxjs';
import { BudgetEntry, LedgerEntry, Summary, validateEntry } from './budget-engine';
import { Auth } from '../../../core/auth/auth';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';

export interface FinanceFilters {
  department?: string;
  from?: string;
  to?: string;
  month?: string;
  page?: number;
}
export interface FinanceReport {
  data: Summary[];
  totals: { income: number; expenses: number; balance: number };
}
interface EntriesPage {
  data: LedgerEntry[];
  total: number;
  current_page: number;
  last_page: number;
}
export function financeError(error: unknown): string {
  if (!(error instanceof HttpErrorResponse))
    return error instanceof Error ? error.message : 'Unable to complete the request.';
  if (error.status === 0) return 'Cannot reach the server. Check the connection and retry.';
  if (error.status === 401) return 'Your server session has expired. Sign in again.';
  if (error.status === 403) return 'Only accountants and admins can access finance records.';
  if (error.status === 404) return 'This record no longer exists. Refresh the list.';
  if (error.status === 419) return 'Your session has expired. Sign in again before saving.';
  if (error.status === 422)
    return (
      Object.values(error.error?.errors ?? {})
        .flat()
        .join(' ') || 'Check the entered values.'
    );
  if (error.status === 409) return 'This automatic record must be corrected in its source module.';
  if (error.status === 429) return 'Too many attempts. Please wait a minute and retry.';
  return 'The server could not complete the request. Please retry.';
}
@Injectable({ providedIn: 'root' })
export class BudgetStore {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(Auth);
  private readonly metrics = inject(PerformanceMetrics);
  readonly allowed = computed(() =>
    ['admin', 'accountant'].includes(this.auth.currentRole() ?? ''),
  );
  private readonly records = signal<LedgerEntry[]>([]);
  readonly ledger = computed(() => (this.allowed() ? this.records() : []));
  readonly report = signal<FinanceReport | null>(null);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly error = signal('');
  readonly totalRecords = signal(0);
  readonly currentPage = signal(1);
  readonly lastPage = signal(1);
  private requestId = 0;
  private filters: FinanceFilters = {};
  clear(): void {
    this.requestId++;
    this.records.set([]);
    this.report.set(null);
    this.totalRecords.set(0);
    this.loading.set(false);
  }
  async load(filters: FinanceFilters = this.filters): Promise<void> {
    const request = ++this.requestId;
    const account = this.auth.currentUser();
    this.filters = { ...filters };
    this.records.set([]);
    this.report.set(null);
    this.error.set('');
    if (!this.allowed()) {
      this.loading.set(false);
      return;
    }
    this.loading.set(true);
    let params = new HttpParams();
    for (const [key, value] of Object.entries(filters))
      if (value && value !== 'All') params = params.set(key, value);
    try {
      const response = await firstValueFrom(
        forkJoin({
          entries: this.http.get<EntriesPage>('/api/finance/entries', { ...apiOptions, params }),
          report: this.http.get<FinanceReport>('/api/finance/summary', {
            ...apiOptions,
            params: params.delete('page'),
          }),
        }),
      );
      if (request !== this.requestId || !this.allowed() || this.auth.currentUser() !== account) return;
      this.records.set(response.entries.data);
      this.report.set(response.report);
      this.totalRecords.set(response.entries.total);
      this.currentPage.set(response.entries.current_page);
      this.lastPage.set(response.entries.last_page);
    } catch (e) {
      if (request === this.requestId) {
        this.error.set(financeError(e));
      }
    } finally {
      if (request === this.requestId) this.loading.set(false);
    }
  }
  async save(entry: BudgetEntry, editingId?: string): Promise<void> {
    if (!this.allowed()) throw new Error('Accountant or admin access required.');
    const error = validateEntry(entry);
    if (error) throw new Error(error);
    if (this.saving()) throw new Error('A save is already in progress.');
    this.saving.set(true);
    const finish = this.metrics.startSave();
    let failed = true;
    const body = {
      department: entry.department,
      type: entry.type,
      amount: entry.amount.toFixed(2),
      date: entry.date,
      description: entry.description.trim(),
      category: entry.category ?? 'other',
    };
    try {
      await initializeCsrf(this.http);
      await firstValueFrom(
        editingId
          ? this.http.put('/api/finance/entries/' + encodeURIComponent(editingId), body, apiOptions)
          : this.http.post('/api/finance/entries', body, apiOptions),
      );
      await this.load({ ...this.filters, page: 1 });
      failed = !!this.error();
    } catch (e) {
      throw new Error(financeError(e));
    } finally {
      this.saving.set(false);
      finish(failed);
    }
  }
  async remove(id: string): Promise<void> {
    if (!this.allowed() || this.saving()) throw new Error('Cannot delete this record now.');
    this.saving.set(true);
    try {
      await initializeCsrf(this.http);
      await firstValueFrom(this.http.delete('/api/finance/entries/' + encodeURIComponent(id), apiOptions));
      await this.load({ ...this.filters, page: 1 });
    } catch (e) {
      throw new Error(financeError(e));
    } finally {
      this.saving.set(false);
    }
  }
}
