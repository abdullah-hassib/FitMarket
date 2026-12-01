import { PerformanceMetrics } from '../../../core/performance/performance-metrics';
import { CurrencyPipe } from '@angular/common';
import { Component, computed, effect, inject, signal, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { BudgetChart } from '../components/budget-chart';
import { BudgetStore, financeError } from '../services/budget-store';
import { BudgetEntry, DEPARTMENTS, LedgerEntry, validDate } from '../services/budget-engine';
@Component({
  selector: 'app-budgets-page',
  imports: [FormsModule, CurrencyPipe, BudgetChart],
  templateUrl: './budgets-page.html',
  styleUrl: './budgets-page.css',
})
export class BudgetsPage implements OnInit {
  readonly store = inject(BudgetStore);
  readonly metrics = inject(PerformanceMetrics);
  readonly departments = DEPARTMENTS;
  readonly department = signal('All');
  readonly from = signal('');
  readonly to = signal('');
  readonly month = signal('');
  readonly restoring = signal(true);
  readonly filterError = computed(() =>
    (this.from() && !validDate(this.from())) ||
    (this.to() && !validDate(this.to())) ||
    (this.from() && this.to() && this.from() > this.to())
      ? 'Choose a valid date range with the start on or before the end.'
      : '',
  );
  readonly rows = this.store.ledger;
  readonly summaries = computed(() =>
    this.store.allowed() ? (this.store.report()?.data ?? []) : [],
  );
  readonly totals = computed(() =>
    this.store.allowed()
      ? (this.store.report()?.totals ?? { income: 0, expenses: 0, balance: 0 })
      : { income: 0, expenses: 0, balance: 0 },
  );
  editingId?: string;
  deletingId?: string;
  draft: Omit<BudgetEntry, 'amount'> & { amount: number | null } = this.emptyDraft();
  message = '';
  error = '';
  username = '';
  password = '';
  signingIn = false;
  constructor() {
    effect(() => {
      const allowed = this.store.allowed();
      const department = this.department();
      const from = this.from();
      const to = this.to();
      const month = this.month();
      if (!allowed || this.filterError()) this.store.clear();
      else void this.store.load({ department, from, to, month });
    });
  }
  async ngOnInit(): Promise<void> {
    try {
      await this.store.session.restore();
    } catch (e) {
      this.error = financeError(e);
    } finally {
      this.restoring.set(false);
    }
  }
  async signIn(): Promise<void> {
    this.signingIn = true;
    this.error = '';
    try {
      await this.store.session.login(this.username, this.password);
    } catch (e) {
      this.error = financeError(e);
    } finally {
      this.password = '';
      this.signingIn = false;
    }
  }
  async signOut(): Promise<void> {
    try {
      await this.store.session.logout();
      this.store.clear();
      this.cancel();
    } catch (e) {
      this.error = financeError(e);
    }
  }
  private emptyDraft(): Omit<BudgetEntry, 'amount'> & { amount: number | null } {
    return {
      id: '',
      department: 'Training',
      type: 'income',
      amount: null,
      date: new Date().toISOString().slice(0, 10),
      description: '',
      category: 'other',
    };
  }
  edit(row: LedgerEntry): void {
    if (row.source !== 'manual' || !this.store.allowed()) return;
    this.editingId = row.id;
    this.draft = { ...row };
    this.error = '';
    this.message = 'Record opened for editing.';
    document.getElementById('record-description')?.focus();
  }
  cancel(): void {
    this.editingId = undefined;
    this.draft = this.emptyDraft();
    this.error = '';
  }
  async save(): Promise<void> {
    this.error = '';
    try {
      await this.store.save({ ...this.draft, amount: this.draft.amount ?? 0 }, this.editingId);
      this.message = this.editingId ? 'Record updated.' : 'Record added.';
      this.cancel();
    } catch (e) {
      this.error = financeError(e);
    }
  }
  async deleteRecord(): Promise<void> {
    if (!this.deletingId) return;
    try {
      await this.store.remove(this.deletingId);
      this.message = 'Record deleted.';
      this.deletingId = undefined;
      this.cancel();
    } catch (e) {
      this.error = financeError(e);
    }
  }
  changePage(page: number): void {
    void this.store.load({
      department: this.department(),
      from: this.from(),
      to: this.to(),
      month: this.month(),
      page,
    });
  }
}
