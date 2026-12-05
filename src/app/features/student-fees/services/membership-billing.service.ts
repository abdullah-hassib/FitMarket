import { HttpClient, httpResource } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { Auth } from '../../../core/auth/auth';
import { MembershipInvoice, MembershipPayment, MembershipRefund, TestPaymentMethod } from '../models/membership-billing.model';

interface ResponseData<T> {
  data: T;
}

const options = { headers: { Accept: 'application/json' }, timeout: 8000 };

@Injectable()
export class MembershipBillingService {
  private readonly auth = inject(Auth);
  private readonly http = inject(HttpClient);

  readonly invoices = this.list<MembershipInvoice>('/api/invoices');
  readonly payments = this.list<MembershipPayment>('/api/payments');
  readonly refunds = this.list<MembershipRefund>('/api/refunds');

  issue(subscriptionId: string): Promise<void> {
    return this.change('/api/invoices', { subscriptionId });
  }

  pay(id: string, method: TestPaymentMethod): Promise<void> {
    return this.change(`/api/invoices/${encodeURIComponent(id)}/pay`, { method });
  }

  refund(id: string): Promise<void> {
    return this.change(`/api/invoices/${encodeURIComponent(id)}/refund`, {});
  }

  reload(): void {
    this.invoices.reload();
    this.payments.reload();
    this.refunds.reload();
  }

  private list<T>(url: string) {
    return httpResource<ResponseData<T[]>>(() =>
      this.auth.currentUser() ? { url, ...options } : undefined,
    );
  }

  private async change(url: string, body: object): Promise<void> {
    const account = this.auth.currentUser();
    if (!account) throw new Error('Sign in to manage your invoices.');
    await firstValueFrom(this.http.get('/sanctum/csrf-cookie', options));
    if (this.auth.currentUser() !== account) throw new Error('Your session changed. Please try again.');

    await firstValueFrom(this.http.post(url, body, options));
  }
}
