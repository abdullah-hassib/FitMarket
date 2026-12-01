import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { RouterTestingHarness } from '@angular/router/testing';
import { budgetsGuard } from '../services/budget-access';
describe('Finance route', () => {
  it('lazy loads a server sign-in screen rather than trusting the local demo login', async () => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
        provideRouter([
          {
            path: 'budgets',
            canActivate: [budgetsGuard],
            loadComponent: () => import('./budgets-page').then((m) => m.BudgetsPage),
          },
        ]),
      ],
    });
    const harness = await RouterTestingHarness.create('/budgets');
    const http = TestBed.inject(HttpTestingController);
    http.expectOne('/api/session').flush({ user: null });
    await harness.fixture.whenStable();
    harness.detectChanges();
    expect(harness.routeNativeElement?.textContent).toContain('server account');
    expect(harness.routeNativeElement?.querySelector('table')).toBeNull();
    http.verify();
  });
});
