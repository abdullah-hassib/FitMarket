import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { RouterTestingHarness } from '@angular/router/testing';
import { roleGuard } from '../../../core/auth/auth.guard';
import { Auth } from '../../../core/auth/auth';
import { ComingSoon } from '../../../shared/components/coming-soon/coming-soon';
describe('Finance route', () => {
  it('redirects a guest to the canonical login page', async () => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
        provideRouter([
          { path: 'login', component: ComingSoon },
          {
            path: 'budgets',
            canActivate: [roleGuard(['admin', 'accountant'])],
            loadComponent: () => import('./budgets-page').then((m) => m.BudgetsPage),
          },
        ]),
      ],
    });
    const restore = TestBed.inject(Auth).restoreSession();
    const http = TestBed.inject(HttpTestingController);
    http.expectOne('/api/session').flush({ user: null });
    await restore;
    const harness = await RouterTestingHarness.create('/budgets');
    harness.detectChanges();
    expect(harness.routeNativeElement?.textContent).toContain('coming soon');
    expect(harness.routeNativeElement?.querySelector('table')).toBeNull();
    http.verify();
  });
});
