import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { PayrollApiService } from './payroll-api.service';

describe('PayrollApiService (HTTP API mode)', () => {
  let service: PayrollApiService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
      ],
    });
    service = TestBed.inject(PayrollApiService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('loads monthly payroll, updates salary/adjustments, and runs payroll via API', async () => {
    const loadPromise = service.loadMonth('2026-11');
    const loadReq = httpMock.expectOne('/api/payroll?month=2026-11');
    expect(loadReq.request.method).toBe('GET');
    loadReq.flush({
      month: '2026-11',
      commissionRatePercent: 5,
      employees: [{ id: 101, name: 'Nour Samir', jobTitle: 'Gym Manager', baseSalary: 12500 }],
      adjustments: [],
      sales: [],
    });
    expect((await loadPromise).employees.length).toBe(1);

    const salaryPromise = service.updateBaseSalary(101, 13000);
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const salaryReq = httpMock.expectOne('/api/payroll/employees/101');
    expect(salaryReq.request.method).toBe('PATCH');
    salaryReq.flush(null);
    await salaryPromise;

    const adjPromise = service.upsertAdjustment({
      employeeId: 101,
      month: '2026-11',
      allowances: 500,
      deductions: 100,
    });
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const adjReq = httpMock.expectOne('/api/payroll/adjustments');
    expect(adjReq.request.method).toBe('PUT');
    adjReq.flush(null);
    await adjPromise;

    const runPromise = service.runMonthlyPayroll('2026-11', 5);
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const runReq = httpMock.expectOne('/api/payroll/run');
    expect(runReq.request.method).toBe('POST');
    runReq.flush(null);
    await runPromise;
  });

  it('propagates 403 forbidden for unauthorized API calls', async () => {
    const promise = service.loadMonth('2026-11');
    httpMock
      .expectOne('/api/payroll?month=2026-11')
      .flush({ message: 'Forbidden' }, { status: 403, statusText: 'Forbidden' });
    let caughtStatus = 0;
    try {
      await promise;
    } catch (err) {
      caughtStatus = (err as { status: number }).status;
    }
    expect(caughtStatus).toBe(403);
  });
});
