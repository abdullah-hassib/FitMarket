import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { ApplicationConfig, inject, provideAppInitializer, provideBrowserGlobalErrorListeners } from '@angular/core';
import { provideRouter } from '@angular/router';
import { routes } from './app.routes';
import { Auth } from './core/auth/auth';
import { sessionExpiryInterceptor } from './core/auth/session-expiry.interceptor';
import { BUDGET_ROLE } from './features/budgets/services/budget-access';

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideHttpClient(withInterceptors([sessionExpiryInterceptor])),
    provideAppInitializer(() => {
      void inject(Auth).restoreSession();
    }),
    provideRouter(routes),
    {
      provide: BUDGET_ROLE,
      useFactory: () => {
        const auth = inject(Auth);
        return () => auth.currentRole();
      }
    }
  ]
};
