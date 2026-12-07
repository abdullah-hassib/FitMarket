import { HttpClient, httpResource } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { Auth } from '../../../core/auth/auth';
import { MembershipPlan, MembershipSubscription } from '../models/membership.model';

interface ResponseData<T> {
  data: T;
}

const json = { Accept: 'application/json' };
const options = { headers: json, timeout: 8000 };

@Injectable()
export class MembershipService {
  private readonly auth = inject(Auth);
  private readonly http = inject(HttpClient);

  readonly plans = httpResource<ResponseData<MembershipPlan[]>>(() => ({
    url: '/api/membership-plans',
    ...options,
  }));

  readonly history = httpResource<ResponseData<MembershipSubscription[]>>(() =>
    this.auth.currentUser() ? { url: '/api/memberships', ...options } : undefined,
  );

  request(planId: string): Promise<void> {
    return this.change('/api/memberships', { planId });
  }

  cancel(id: string): Promise<void> {
    return this.change(`/api/memberships/${encodeURIComponent(id)}/cancel`, {});
  }

  private async change(url: string, body: object): Promise<void> {
    const account = this.auth.currentUser();
    if (!account) throw new Error('Sign in again to manage your membership.');
    await firstValueFrom(this.http.get('/sanctum/csrf-cookie', options));
    if (this.auth.currentUser() !== account) throw new Error('Your session changed. Please try again.');

    await firstValueFrom(this.http.post<ResponseData<MembershipSubscription>>(url, body, options));
    if (this.auth.currentUser() === account) this.history.reload();
  }
}
