import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { PerformanceMetrics, privacyOptions, routeGroup } from './performance-metrics';
import { metricsInterceptor } from './metrics.interceptor';
describe('Performance metrics', () => {
  beforeEach(() =>
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        provideHttpClient(withInterceptors([metricsInterceptor])),
        provideHttpClientTesting(),
      ],
    }),
  );
  it('computes request-weighted error rate, excludes canceled requests and keeps no URLs or bodies', () => {
    const client = TestBed.inject(HttpClient),
      http = TestBed.inject(HttpTestingController),
      metrics = TestBed.inject(PerformanceMetrics);
    client.get('/api/finance/entries?description=private').subscribe();
    http.expectOne('/api/finance/entries?description=private').flush({ private: 'do not collect' });
    client.get('/api/finance/summary').subscribe({ error: () => {} });
    http.expectOne('/api/finance/summary').flush({}, { status: 500, statusText: 'Error' });
    const canceled = client.get('/api/finance/summary').subscribe();
    canceled.unsubscribe();
    http.expectOne('/api/finance/summary');
    expect(metrics.requests()).toBe(2);
    expect(metrics.errorRate()).toBe(50);
    expect(JSON.stringify(metrics.samples())).not.toContain('private');
    http.verify();
  });
  it('records an interaction once and retains only 100 diagnostic samples', () => {
    const metrics = TestBed.inject(PerformanceMetrics);
    const end = metrics.startSave();
    end(false);
    end(true);
    expect(metrics.samples().length).toBe(1);
    expect(metrics.samples()[0].failed).toBe(0);
    for (let i = 0; i < 110; i++)
      metrics.record({ name: 'fm_route_load', value: i, group: 'home', failed: 0 });
    expect(metrics.samples().length).toBe(100);
  });
  it('removes identifiers from route names and masks sensitive capture channels', () => {
    expect(routeGroup('/shop/order/123?email=private')).toBe('shop');
    expect(privacyOptions.browser.urlSanitizer('https://example.test/profile?name=private')).toBe(
      'https://example.test/profile',
    );
    expect(privacyOptions.dom.inputSanitizer).toBe(true);
    expect(privacyOptions.network.isEnabled).toBe(false);
    expect(privacyOptions.console.isEnabled).toBe(false);
  });
});
