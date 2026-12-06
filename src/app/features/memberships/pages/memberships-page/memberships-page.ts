import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Auth } from '../../../../core/auth/auth';
import { MembershipService } from '../../services/membership.service';

@Component({
  selector: 'app-memberships-page',
  imports: [RouterLink, DatePipe],
  providers: [MembershipService],
  templateUrl: './memberships-page.html',
  styleUrl: './memberships-page.css',
})
export class MembershipsPage {
  readonly auth = inject(Auth);
  readonly memberships = inject(MembershipService);
  readonly message = signal('');
  readonly error = signal('');
  readonly saving = signal(false);

  readonly plans = computed(() => this.memberships.plans.hasValue() ? this.memberships.plans.value().data : []);
  readonly userSubscriptions = computed(() =>
    this.auth.currentUser() && this.memberships.history.hasValue() ? this.memberships.history.value().data : [],
  );
  readonly canSubscribe = computed(() =>
    this.auth.currentRole() === 'trainee' && this.memberships.history.hasValue()
      && !this.memberships.history.isLoading() && !this.saving()
      && !this.userSubscriptions().some(sub => sub.status === 'pending' || sub.status === 'active'),
  );

  planName(id: string): string {
    return this.plans().find(plan => plan.id === id)?.name ?? id;
  }

  async subscribe(planId: string): Promise<void> {
    if (!this.canSubscribe()) return;
    await this.submit(
      () => this.memberships.request(planId),
      'Membership requested. Visit Student Fees to issue and pay your invoice.',
    );
  }

  async cancel(id: string): Promise<void> {
    if (this.saving() || !this.userSubscriptions().some(sub => sub.id === id && sub.canCancel)) return;
    await this.submit(() => this.memberships.cancel(id), 'Membership cancelled.');
  }

  private async submit(action: () => Promise<void>, message: string): Promise<void> {
    this.message.set('');
    this.error.set('');
    this.saving.set(true);
    const account = this.auth.currentUser();

    try {
      await action();
      if (this.auth.currentUser() === account) this.message.set(message);
    } catch (error) {
      if (error instanceof HttpErrorResponse && error.status === 401) {
        this.error.set('Your session expired. Sign in again to manage memberships.');
      } else if (this.auth.currentUser() === account) {
        this.error.set(membershipError(error));
        if (error instanceof HttpErrorResponse && error.status === 409) this.memberships.history.reload();
      }
    } finally {
      this.saving.set(false);
    }
  }
}

function membershipError(error: unknown): string {
  if (error instanceof HttpErrorResponse) {
    if (error.status === 419) return 'Could not verify your session. Refresh and try again.';
    if (error.status === 403) return 'Only trainees can request a membership.';
    if (error.status === 422) return error.error?.errors?.planId?.[0] ?? 'Check your membership selection.';
    if (error.status === 409) return error.error?.message ?? 'Your membership status changed. Try again.';
    if (error.status === 404) return 'This membership is no longer available.';
    return 'Could not reach the membership service. Please try again.';
  }

  return error instanceof Error ? error.message : 'Could not update the membership. Please try again.';
}
