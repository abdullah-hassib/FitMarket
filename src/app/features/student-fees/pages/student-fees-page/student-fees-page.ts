import { CurrencyPipe, DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Auth } from '../../../../core/auth/auth';
import { MembershipService } from '../../../memberships/services/membership.service';
import { TestPaymentMethod } from '../../models/membership-billing.model';
import { MembershipBillingService } from '../../services/membership-billing.service';

@Component({
  selector: 'app-student-fees-page',
  imports: [CurrencyPipe, DatePipe, FormsModule, RouterLink],
  providers: [MembershipBillingService, MembershipService],
  templateUrl: './student-fees-page.html',
  styleUrl: './student-fees-page.css',
})
export class StudentFeesPage {
  readonly auth = inject(Auth);
  readonly billing = inject(MembershipBillingService);
  readonly memberships = inject(MembershipService);

  readonly invoices = computed(() => this.billing.invoices.hasValue() ? this.billing.invoices.value().data : []);
  readonly payments = computed(() => this.billing.payments.hasValue() ? this.billing.payments.value().data : []);
  readonly refunds = computed(() => this.billing.refunds.hasValue() ? this.billing.refunds.value().data : []);
  readonly pending = computed(() => {
    if (!this.memberships.history.hasValue() || !this.billing.invoices.hasValue()) return [];
    const invoiced = new Set(this.invoices().map(invoice => invoice.subscriptionId));
    return this.memberships.history.value().data.filter(sub => sub.status === 'pending' && !invoiced.has(sub.id));
  });
  readonly loading = computed(() => this.billing.invoices.isLoading() || this.billing.payments.isLoading()
    || this.billing.refunds.isLoading() || this.memberships.history.isLoading());
  readonly loadError = computed(() => this.billing.invoices.error() || this.billing.payments.error()
    || this.billing.refunds.error() || this.memberships.history.error());
  readonly saving = signal(false);
  readonly message = signal('');
  readonly error = signal('');
  method: TestPaymentMethod = 'test-visa';

  planName(id: string): string {
    return this.memberships.plans.hasValue()
      ? this.memberships.plans.value().data.find(plan => plan.id === id)?.name ?? id
      : id;
  }

  reload(): void {
    this.billing.reload();
    this.memberships.history.reload();
  }

  issue(id: string): Promise<void> {
    return this.submit(() => this.billing.issue(id), 'Invoice ready.');
  }

  pay(id: string): Promise<void> {
    return this.submit(() => this.billing.pay(id, this.method), 'Simulated payment approved. Your membership is active.');
  }

  refund(id: string): Promise<void> {
    return this.submit(() => this.billing.refund(id), 'Full simulated refund recorded.');
  }

  private async submit(action: () => Promise<void>, message: string): Promise<void> {
    if (this.saving()) return;
    this.saving.set(true);
    this.message.set('');
    this.error.set('');
    const account = this.auth.currentUser();

    try {
      await action();
      if (this.auth.currentUser() !== account) return;
      this.message.set(message);
      this.reload();
    } catch (error) {
      if (error instanceof HttpErrorResponse) {
        if (error.status === 401) this.error.set('Your session expired. Sign in again.');
        else if (error.status === 419) this.error.set('Could not verify your session. Refresh and try again.');
        else if (error.status === 0 || error.status >= 500) this.error.set('Billing is unavailable. Please try again.');
        else this.error.set(error.error?.message ?? 'Could not update this invoice.');
        if (error.status === 409 && this.auth.currentUser() === account) this.reload();
      } else {
        this.error.set(error instanceof Error ? error.message : 'Could not update this invoice.');
      }
    } finally {
      this.saving.set(false);
    }
  }
}
