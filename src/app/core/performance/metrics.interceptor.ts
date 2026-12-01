import { inject } from '@angular/core';
import { HttpErrorResponse, HttpInterceptorFn, HttpResponse } from '@angular/common/http';
import { tap } from 'rxjs';
import { PerformanceMetrics } from './performance-metrics';
export const metricsInterceptor: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/')) return next(request);
  const metrics = inject(PerformanceMetrics);
  let recorded = false;
  const record = (failed: boolean) => {
    if (!recorded) {
      recorded = true;
      metrics.record({
        name: 'fm_api_request',
        value: failed ? 1 : 0,
        group: request.url.startsWith('/api/finance/') ? 'finance' : 'api',
        failed: failed ? 1 : 0,
      });
    }
  };
  return next(request).pipe(
    tap({
      next: (event) => {
        if (event instanceof HttpResponse) record(false);
      },
      error: (error: HttpErrorResponse) => record(error.status === 0 || error.status >= 400),
    }),
  );
};
