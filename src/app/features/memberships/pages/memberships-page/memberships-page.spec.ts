import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { Auth } from '../../../../core/auth/auth';
import { SessionUser } from '../../../../models/user.model';
import { MembershipSubscription } from '../../models/membership.model';
import { MembershipsPage } from './memberships-page';

const plans = [
  { id: 'basic', name: 'Basic', priceEGP: 500, durationMonths: 1, benefits: ['Gym access'] },
  { id: 'standard', name: 'Standard', priceEGP: 1200, durationMonths: 3, benefits: ['Group classes'] },
  { id: 'premium', name: 'Premium', priceEGP: 4000, durationMonths: 12, benefits: ['Personal training'] },
];
const trainee: SessionUser = {
  id: 42, name: 'Trainee', username: 'trainee', email: 'trainee@example.test', role: 'trainee',
};
const pending: MembershipSubscription = {
  id: 'membership-1', planId: 'basic', status: 'pending', priceEGP: 500, durationMonths: 1,
  canCancel: true, createdAt: '2026-12-05T10:00:00Z', startDate: null, endDate: null, cancelledAt: null,
};

describe('MembershipsPage', () => {
  const account = signal<SessionUser | null>(null);
  let fixture: ComponentFixture<MembershipsPage>;
  let page: MembershipsPage;
  let http: HttpTestingController;

  beforeEach(async () => {
    account.set(null);
    await TestBed.configureTestingModule({
      imports: [MembershipsPage],
      providers: [
        provideRouter([]), provideHttpClient(), provideHttpClientTesting(),
        { provide: Auth, useValue: {
          currentUser: account,
          currentRole: () => account()?.role ?? null,
          isLoggedIn: () => account() !== null,
          restoring: () => false,
        } },
      ],
    }).compileComponents();
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  async function open(user: SessionUser | null, subscriptions: MembershipSubscription[] = []): Promise<void> {
    account.set(user);
    fixture = TestBed.createComponent(MembershipsPage);
    page = fixture.componentInstance;
    fixture.detectChanges();
    TestBed.tick();
    http.expectOne({ url: '/api/membership-plans', method: 'GET' }).flush({ data: plans });
    if (user) http.expectOne('/api/memberships').flush({ data: subscriptions });
    await fixture.whenStable();
    fixture.detectChanges();
  }

  async function csrf(): Promise<void> {
    http.expectOne('/sanctum/csrf-cookie').flush(null, { status: 204, statusText: 'No Content' });
    await Promise.resolve();
  }

  it('lists the public catalog without requesting guest history', async () => {
    await open(null);
    http.expectNone('/api/memberships');
    expect(fixture.nativeElement.querySelectorAll('.plan-card').length).toBe(3);
    expect(fixture.nativeElement.textContent).toContain('Login to Subscribe');
  });

  it('submits only the plan and displays pending history without creating an invoice', async () => {
    await open(trainee);
    const first = page.subscribe('basic');
    const duplicate = page.subscribe('standard');
    await csrf();
    const request = http.expectOne({ url: '/api/memberships', method: 'POST' });
    expect(request.request.body).toEqual({ planId: 'basic' });
    request.flush({ data: pending }, { status: 201, statusText: 'Created' });
    await Promise.all([first, duplicate]);
    TestBed.tick();
    http.expectOne({ url: '/api/memberships', method: 'GET' }).flush({ data: [pending] });
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('Awaiting payment');
    expect(page.canSubscribe()).toBe(false);
    http.expectNone(request => request.url.includes('invoice'));
  });

  it('blocks active or pending duplicates and staff requests', async () => {
    await open(trainee, [pending]);
    expect(page.canSubscribe()).toBe(false);
    await page.subscribe('premium');
    http.expectNone('/sanctum/csrf-cookie');
    fixture.destroy();
    await open(trainee, [{ ...pending, status: 'active' }]);
    expect(page.canSubscribe()).toBe(false);
    fixture.destroy();
    await open({ ...trainee, role: 'accountant' });
    expect(page.canSubscribe()).toBe(false);
    expect(fixture.nativeElement.textContent).toContain('Only trainees can request memberships.');
  });

  it('restores server history on a fresh page and submits cancellation', async () => {
    await open(trainee, [pending]);
    fixture.destroy();
    await open(trainee, [pending]);
    expect(page.userSubscriptions()).toEqual([pending]);
    const result = page.cancel(pending.id);
    await csrf();
    const cancelled = { ...pending, status: 'cancelled', canCancel: false, cancelledAt: pending.createdAt };
    http.expectOne({ url: '/api/memberships/membership-1/cancel', method: 'POST' })
      .flush({ data: cancelled });
    await result;
    TestBed.tick();
    http.expectOne('/api/memberships').flush({ data: [cancelled] });
    await fixture.whenStable();
    fixture.detectChanges();
    expect(page.canSubscribe()).toBe(true);
    expect(fixture.nativeElement.textContent).toContain('Membership cancelled.');
    expect(fixture.nativeElement.textContent).not.toContain('Withdraw Request');
  });

  it('clears the previous account history on a session change', async () => {
    await open(trainee, [pending]);
    account.set({ ...trainee, id: 88 });
    TestBed.tick();
    expect(page.userSubscriptions()).toEqual([]);
    http.expectOne('/api/memberships').flush({ data: [] });
    await fixture.whenStable();
    expect(page.userSubscriptions()).toEqual([]);
  });

  it('shows Laravel validation and session expiration errors', async () => {
    await open(trainee);
    const invalid = page.subscribe('unknown');
    await csrf();
    http.expectOne('/api/memberships').flush({ errors: { planId: ['Invalid membership plan.'] } },
      { status: 422, statusText: 'Unprocessable Content' });
    await invalid;
    expect(page.error()).toBe('Invalid membership plan.');

    const expired = page.subscribe('basic');
    await csrf();
    http.expectOne('/api/memberships').flush({}, { status: 401, statusText: 'Unauthorized' });
    await expired;
    expect(page.error()).toContain('Your session expired');
  });

  it('reloads server history after a duplicate conflict', async () => {
    await open(trainee);
    const attempt = page.subscribe('basic');
    await csrf();
    http.expectOne('/api/memberships').flush({ message: 'You already have a pending or active membership.' },
      { status: 409, statusText: 'Conflict' });
    await attempt;
    TestBed.tick();
    http.expectOne('/api/memberships').flush({ data: [pending] });
    await fixture.whenStable();
    expect(page.error()).toContain('already have');
    expect(page.canSubscribe()).toBe(false);
  });
});
