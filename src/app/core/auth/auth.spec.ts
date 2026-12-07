import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { ActivatedRouteSnapshot, provideRouter, RouterStateSnapshot } from '@angular/router';
import { Auth } from './auth';
import { authGuard, roleGuard } from './auth.guard';
import { sessionExpiryInterceptor } from './session-expiry.interceptor';

const trainee = { id: 24, name: 'FitMarket Trainee', username: 'trainee', email: 'trainee@example.test', role: 'trainee' } as const;
const registration = { username: trainee.username, name: trainee.name, email: trainee.email, password: 'test-password-123' };

describe('Laravel session authentication', () => {
  let auth: Auth;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(withInterceptors([sessionExpiryInterceptor])),
        provideHttpClientTesting(),
        provideRouter([]),
      ],
    });
    auth = TestBed.inject(Auth);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  async function restore(user: typeof trainee | null = null): Promise<void> {
    const restoration = auth.restoreSession();
    http.expectOne({ url: '/api/session', method: 'GET' }).flush({ user });
    await restoration;
  }

  async function initializeCsrf(): Promise<void> {
    await Promise.resolve();
    http.expectOne({ url: '/sanctum/csrf-cookie', method: 'GET' })
      .flush(null, { status: 204, statusText: 'No Content' });
    await Promise.resolve();
  }

  it('restores the session once and ignores browser-stored account IDs', async () => {
    sessionStorage.setItem('fitmarket_session_user_id_v1', '999');
    try {
      const pending = auth.restoreSession();
      expect(auth.restoreSession()).toBe(pending);
      expect(auth.restoring()).toBe(true);
      expect(auth.currentRole()).toBeNull();
      http.expectOne('/api/session').flush({ user: trainee });
      await pending;
      expect(auth.currentUser()).toEqual(trainee);
      expect(auth.restoring()).toBe(false);
    } finally {
      sessionStorage.removeItem('fitmarket_session_user_id_v1');
    }
  });

  it('waits for restoration before deciding guard access', async () => {
    const route = new ActivatedRouteSnapshot();
    const state = {} as RouterStateSnapshot;
    const signedIn = TestBed.runInInjectionContext(() => authGuard(route, state));
    const privileged = TestBed.runInInjectionContext(() => roleGuard(['admin', 'accountant'])(route, state));
    http.expectOne('/api/session').flush({ user: trainee });
    expect(await signedIn).toBe(true);
    expect((await privileged)?.toString()).toBe('/');
  });

  it('signs in and logs out via the session endpoints after initializing CSRF', async () => {
    await restore();
    const login = auth.login(' trainee ', registration.password);
    expect(auth.busy()).toBe(true);
    await initializeCsrf();
    const request = http.expectOne({ url: '/api/session', method: 'POST' });
    expect(request.request.body).toEqual({ username: trainee.username, password: registration.password });
    request.flush({ user: trainee });
    expect(await login).toBeNull();
    expect(auth.currentRole()).toBe('trainee');
    const logout = auth.logout();
    await initializeCsrf();
    http.expectOne({ url: '/api/session', method: 'DELETE' }).flush({ message: 'Signed out.' });
    expect(await logout).toBeNull();
    expect(auth.currentUser()).toBeNull();
    expect(auth.busy()).toBe(false);
  });

  it('reports invalid credentials without creating a session', async () => {
    await restore();
    const login = auth.login('trainee', 'wrong');
    await initializeCsrf();
    http.expectOne({ url: '/api/session', method: 'POST' })
      .flush({ message: 'Invalid credentials' }, { status: 401, statusText: 'Unauthorized' });
    expect(await login).toBe('Invalid username or password.');
    expect(auth.isLoggedIn()).toBe(false);
  });

  it('registers without signing in and displays Laravel validation messages', async () => {
    await restore();
    const signup = auth.signup(registration);
    await initializeCsrf();
    const request = http.expectOne({ url: '/api/register', method: 'POST' });
    expect(request.request.body).toEqual(registration);
    request.flush({ user: trainee }, { status: 201, statusText: 'Created' });
    expect(await signup).toBeNull();
    expect(auth.currentUser()).toBeNull();

    const duplicate = auth.signup(registration);
    await initializeCsrf();
    http.expectOne('/api/register').flush(
      { errors: { email: ['The email has already been taken.'] } },
      { status: 422, statusText: 'Unprocessable Content' },
    );
    expect(await duplicate).toContain('The email has already been taken.');
  });

  it('reports an unreachable backend and allows a session retry', async () => {
    const first = auth.restoreSession();
    http.expectOne('/api/session').error(new ProgressEvent('network error'));
    await first;
    expect(auth.sessionMessage()).toContain('Could not check your session');
    expect(auth.isLoggedIn()).toBe(false);
    const retry = auth.retrySession();
    http.expectOne('/api/session').flush({ user: trainee });
    await retry;
    expect(auth.sessionMessage()).toBe('');
    expect(auth.currentUser()).toEqual(trainee);
  });

  it('clears a stale identity after a protected request returns 401', async () => {
    await restore(trainee);
    TestBed.inject(HttpClient).get('/api/payroll').subscribe({ error: () => undefined });
    http.expectOne('/api/payroll').flush({}, { status: 401, statusText: 'Unauthorized' });
    expect(auth.currentUser()).toBeNull();
    expect(auth.sessionMessage()).toContain('Your session expired');
  });
});
