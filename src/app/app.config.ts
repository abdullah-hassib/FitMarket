import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { ApplicationConfig, inject, provideAppInitializer, provideBrowserGlobalErrorListeners } from '@angular/core';
import { provideRouter } from '@angular/router';
import { routes } from './app.routes';
import { Auth } from './core/auth/auth';
import { sessionExpiryInterceptor } from './core/auth/session-expiry.interceptor';
import { apiFeedbackInterceptor } from './core/http/api-feedback.interceptor';
import { metricsInterceptor } from './core/performance/metrics.interceptor';
import { PerformanceMetrics } from './core/performance/performance-metrics';

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideHttpClient(withInterceptors([sessionExpiryInterceptor, metricsInterceptor, apiFeedbackInterceptor])),
    provideAppInitializer(() => {
      void inject(PerformanceMetrics).start();
      void inject(Auth).restoreSession();
    }),
    provideRouter(routes),
  ]
};
