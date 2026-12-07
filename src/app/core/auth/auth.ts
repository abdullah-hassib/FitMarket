import { HttpClient, HttpErrorResponse, HttpHeaders } from '@angular/common/http';
import { computed, inject, Injectable, signal } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { SessionUser } from '../../models/user.model';

export interface SignupData {
  username: string;
  name: string;
  email: string;
  password: string;
}

interface SessionResponse {
  user: SessionUser | null;
}

const requestOptions = {
  headers: new HttpHeaders({ Accept: 'application/json' }),
  timeout: 8000,
};

@Injectable({ providedIn: 'root' })
export class Auth {
  private readonly http = inject(HttpClient);
  private readonly currentUserState = signal<SessionUser | null>(null);
  private readonly restoringState = signal(true);
  private readonly busyState = signal(false);
  private readonly sessionMessageState = signal('');
  private restoration?: Promise<void>;

  readonly currentUser = this.currentUserState.asReadonly();
  readonly isLoggedIn = computed(() => this.currentUser() !== null);
  readonly currentRole = computed(() => this.currentUser()?.role ?? null);
  readonly restoring = this.restoringState.asReadonly();
  readonly busy = this.busyState.asReadonly();
  readonly sessionMessage = this.sessionMessageState.asReadonly();

  restoreSession(): Promise<void> {
    return (this.restoration ??= this.loadSession());
  }

  private async loadSession(): Promise<void> {
    this.restoringState.set(true);
    this.sessionMessageState.set('');
    try {
      const response = await firstValueFrom(
        this.http.get<SessionResponse>('/api/session', requestOptions),
      );
      this.currentUserState.set(response.user);
    } catch {
      this.currentUserState.set(null);
      this.sessionMessageState.set('Could not check your session. Check your connection and try again.');
    } finally {
      this.restoringState.set(false);
    }
  }

  async retrySession(): Promise<void> {
    if (this.restoring() || this.busy()) return;
    this.restoration = this.loadSession();
    await this.restoration;
  }

  login(username: string, password: string): Promise<string | null> {
    return this.withCsrf(async () => {
      const response = await firstValueFrom(
        this.http.post<SessionResponse>('/api/session', { username: username.trim(), password }, requestOptions),
      );
      this.currentUserState.set(response.user);
    });
  }

  signup(data: SignupData): Promise<string | null> {
    return this.withCsrf(async () => {
      await firstValueFrom(this.http.post<SessionResponse>('/api/register', data, requestOptions));
    });
  }

  async logout(): Promise<string | null> {
    const error = await this.withCsrf(async () => {
      await firstValueFrom(this.http.delete('/api/session', requestOptions));
      this.currentUserState.set(null);
    });
    if (error) this.sessionMessageState.set(error);
    return error;
  }

  expireSession(): void {
    this.currentUserState.set(null);
    this.sessionMessageState.set('Your session expired. Please sign in again.');
  }

  private async withCsrf(action: () => Promise<void>): Promise<string | null> {
    if (this.busy()) return 'An account request is already in progress.';
    this.busyState.set(true);
    try {
      await this.restoreSession();
      await firstValueFrom(this.http.get('/sanctum/csrf-cookie', requestOptions));
      await action();
      this.sessionMessageState.set('');
      return null;
    } catch (error) {
      return authErrorMessage(error);
    } finally {
      this.busyState.set(false);
    }
  }
}

function authErrorMessage(error: unknown): string {
  if (!(error instanceof HttpErrorResponse) || error.status === 0 || error.status >= 500) {
    return 'FitMarket could not reach the server. Check your connection and try again.';
  }
  if (error.status === 401) return 'Invalid username or password.';
  if (error.status === 419) return 'Could not verify your session. Make sure cookies are enabled and try again.';
  if (error.status === 429) return 'Too many attempts. Wait a minute and try again.';
  if (error.status === 422) {
    const errors = error.error?.errors as Record<string, string[]> | undefined;
    return Object.values(errors ?? {}).flat().join(' ') || 'Check your account details and try again.';
  }
  return 'Could not complete your account request. Please try again.';
}
