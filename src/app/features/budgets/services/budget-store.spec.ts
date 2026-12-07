import { signal } from '@angular/core';
import { Auth } from '../../../core/auth/auth';
import { SessionUser } from '../../../models/user.model';
import { sessionExpiryInterceptor } from '../../../core/auth/session-expiry.interceptor';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { BudgetStore } from './budget-store';
const entry = {
  id: '1',
  department: 'Events' as const,
  type: 'expense' as const,
  amount: 20,
  date: '2026-12-01',
  description: 'Venue',
  category: 'event' as const,
  source: 'manual' as const,
};
describe('API BudgetStore', () => {
  const user = signal<SessionUser | null>(null);
  let store: BudgetStore;
  let http: HttpTestingController;
  beforeEach(() => {
    user.set(null);
    TestBed.configureTestingModule({
      providers: [provideRouter([]), provideHttpClient(withInterceptors([sessionExpiryInterceptor])), provideHttpClientTesting(), { provide: Auth, useValue: { currentUser: user, currentRole: () => user()?.role, expireSession: () => user.set(null) } }],
    });
    store = TestBed.inject(BudgetStore);
    http = TestBed.inject(HttpTestingController);
  });
  afterEach(() => http.verify());
  function allow() {
    user.set({ id: 1, name: 'Test', username: 'staff', email: 'staff@example.test', role: 'accountant' });
  }
  function flushReport(balance = -20) {
    http
      .expectOne((r) => r.url === '/api/finance/entries')
      .flush({ data: [entry], total: 51, current_page: 1, last_page: 2 });
    http
      .expectOne((r) => r.url === '/api/finance/summary')
      .flush({
        data: [{ department: 'Events', income: 0, expenses: -balance, balance }],
        totals: { income: 0, expenses: -balance, balance },
      });
  }
  it('does not trust localStorage or a trainee role', async () => {
    localStorage.setItem('fitmarket.budgets.manual.v1', JSON.stringify([entry]));
    await store.load();
    expect(store.ledger()).toEqual([]);
    user.set({ id: 2, name: 'Student', username: 'student', email: 'student@example.test', role: 'trainee' });
    const denied = await store.save(entry).then(
      () => '',
      (e) => e.message,
    );
    expect(denied).toContain('access required');
    http.expectNone('/api/finance/entries');
    localStorage.removeItem('fitmarket.budgets.manual.v1');
  });
  it('uses server totals rather than the current page of records', async () => {
    allow();
    const pending = store.load({ month: '2026-12', department: 'Events' });
    flushReport(-1020);
    await pending;
    expect(store.report()?.totals.balance).toBe(-1020);
    expect(store.totalRecords()).toBe(51);
    expect(store.ledger().length).toBe(1);
  });
  it('saves, refreshes and reports validation failures', async () => {
    allow();
    const saving = store.save(entry);
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const post = http.expectOne('/api/finance/entries');
    expect(post.request.body.source).toBeUndefined();
    expect(post.request.body.amount).toBe('20.00');
    post.flush({ data: entry });
    await Promise.resolve();
    flushReport();
    await saving;
    expect(store.ledger()[0].id).toBe('1');
    const invalid = store.save(entry);
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    http
      .expectOne('/api/finance/entries')
      .flush({ errors: { amount: ['Invalid amount.'] } }, { status: 422, statusText: 'Invalid' });
    expect(
      await invalid.then(
        () => '',
        (e) => e.message,
      ),
    ).toBe('Invalid amount.');
    expect(store.saving()).toBe(false);
  });
  it('clears stale data and handles expired sessions', async () => {
    allow();
    const loading = store.load();
    http
      .expectOne((r) => r.url === '/api/finance/entries')
      .flush({}, { status: 401, statusText: 'Unauthorized' });
    http.match((r) => r.url === '/api/finance/summary');
    await loading;
    expect(store.allowed()).toBe(false);
    expect(store.report()).toBeNull();
    expect(store.error()).toContain('expired');
  });
  it('ignores a slower response from an old filter', async () => {
    allow();
    const old = store.load({ department: 'Events' });
    const older = http.match((r) => r.url.startsWith('/api/finance/'));
    const current = store.load({ department: 'Shop' });
    flushReport(-10);
    await current;
    older[0].flush({ data: [entry], total: 1, current_page: 1, last_page: 1 });
    older[1].flush({ data: [], totals: { income: 999, expenses: 0, balance: 999 } });
    await old;
    expect(store.report()?.totals.balance).toBe(-10);
  });
  it('deletes through the API and refreshes', async () => {
    allow();
    const removing = store.remove('1');
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const req = http.expectOne('/api/finance/entries/1');
    expect(req.request.method).toBe('DELETE');
    req.flush({ message: 'Deleted' });
    await Promise.resolve();
    flushReport();
    await removing;
    expect(store.saving()).toBe(false);
  });
});
