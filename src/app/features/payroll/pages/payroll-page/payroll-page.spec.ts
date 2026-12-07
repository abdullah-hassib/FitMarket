import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { computed, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Auth } from '../../../../core/auth/auth';
import { UserRole } from '../../../../models/user.model';
import { PayrollPage } from './payroll-page';

describe('PayrollPage', () => {
  it('loads only API staff records and clears them when the role becomes trainee', async () => {
    const user = signal({ id: 7, role: 'accountant' as UserRole });
    TestBed.configureTestingModule({ imports: [PayrollPage], providers: [
      provideHttpClient(), provideHttpClientTesting(),
      { provide: Auth, useValue: { currentUser: user, currentRole: computed(() => user().role) } },
    ] });
    const fixture = TestBed.createComponent(PayrollPage);
    const http = TestBed.inject(HttpTestingController);
    fixture.detectChanges();
    http.expectOne(req => req.url === '/api/payroll').flush({
      commissionRatePercent: 5, employees: [{id: 10, name: 'API fixture', jobTitle: 'Coach', baseSalary: 500}],
      adjustments: [], sales: [],
    });
    await fixture.whenStable();
    expect(fixture.componentInstance.rows()[0].employee.name).toBe('API fixture');
    user.set({ id: 8, role: 'trainee' });
    fixture.detectChanges();
    expect(fixture.componentInstance.rows()).toEqual([]);
    http.verify();
  });
});
