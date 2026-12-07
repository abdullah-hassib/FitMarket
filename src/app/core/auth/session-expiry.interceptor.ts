import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { tap } from 'rxjs';
import { Auth } from './auth';

export const sessionExpiryInterceptor: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/') || request.url === '/api/session' || request.url === '/api/register') {
    return next(request);
  }

  const auth = inject(Auth);
  const user = auth.currentUser();
  return next(request).pipe(tap({
    error: (error: unknown) => {
      if (user && user === auth.currentUser() && error instanceof HttpErrorResponse && error.status === 401) {
        auth.expireSession();
      }
    },
  }));
};
