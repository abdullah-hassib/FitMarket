import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { Auth } from '../../../core/auth/auth';
import { BudgetsPage } from './budgets-page';
describe('BudgetsPage reporting flow', () => {
  beforeEach(() =>
    TestBed.configureTestingModule({
      imports: [BudgetsPage],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    }),
  );
  it('restores the server session and renders filtered server totals', async () => {
    const fixture = TestBed.createComponent(BudgetsPage);
    const http = TestBed.inject(HttpTestingController);
    const restore = TestBed.inject(Auth).restoreSession();
    fixture.detectChanges();
    http.expectOne('/api/session').flush({ user: { id: 1, name: 'Test', role: 'accountant' } });
    await restore;
    fixture.detectChanges();
    http
      .expectOne((r) => r.url === '/api/finance/entries')
      .flush({ data: [], total: 0, current_page: 1, last_page: 1 });
    http
      .expectOne((r) => r.url === '/api/finance/summary')
      .flush({
        data: [{ department: 'Events', income: 100, expenses: 120, balance: -20 }],
        totals: { income: 100, expenses: 120, balance: -20 },
      });
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('EGP');
    expect(fixture.componentInstance.totals().balance).toBe(-20);
    expect(fixture.nativeElement.querySelector('caption').textContent).toContain('Chart values');
    fixture.componentInstance.from.set('2026-12-02');
    fixture.componentInstance.to.set('2026-12-01');
    fixture.detectChanges();
    expect(fixture.componentInstance.filterError()).toBeTruthy();
    expect(fixture.componentInstance.store.report()).toBeNull();
    http.verify();
  });
  it('shows sign-in without exposing financial data when no server session exists', async () => {
    const fixture = TestBed.createComponent(BudgetsPage);
    const http = TestBed.inject(HttpTestingController);
    const restore = TestBed.inject(Auth).restoreSession();
    fixture.detectChanges();
    http.expectOne('/api/session').flush({ user: null });
    await restore;
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('input[type=password]')).toBeNull();
    expect(fixture.nativeElement.querySelector('table')).toBeNull();
    http.verify();
  });
});
