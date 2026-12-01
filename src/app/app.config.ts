import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { PerformanceMetrics } from './core/performance/performance-metrics';
import { metricsInterceptor } from './core/performance/metrics.interceptor';
import {
  ApplicationConfig,
  inject,
  provideAppInitializer,
  provideBrowserGlobalErrorListeners,
} from '@angular/core';
import { provideRouter } from '@angular/router';
import { routes } from './app.routes';
import { Auth } from './core/auth/auth';
import { BUDGET_ROLE } from './features/budgets/services/budget-access';

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideHttpClient(withInterceptors([metricsInterceptor])),
    provideAppInitializer(() => {
      void inject(PerformanceMetrics).start();
    }),
    provideRouter(routes),
    {
      provide: BUDGET_ROLE,
      useFactory: () => {
        const auth = inject(Auth);
        return () => auth.currentRole();
      },
    },
  ],
};
