import { HttpClient } from '@angular/common/http';
import { firstValueFrom } from 'rxjs';
import { SKIP_GLOBAL_ERROR_TOAST } from './api-feedback.interceptor';

export const apiOptions = {
  headers: { Accept: 'application/json', [SKIP_GLOBAL_ERROR_TOAST]: '1' },
  timeout: 8000,
};

export function initializeCsrf(http: HttpClient): Promise<unknown> {
  return firstValueFrom(http.get('/sanctum/csrf-cookie', apiOptions));
}
