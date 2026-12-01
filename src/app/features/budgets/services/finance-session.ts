import { Injectable, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { firstValueFrom } from 'rxjs';
@Injectable({ providedIn: 'root' })
export class FinanceSession {
  private readonly http = inject(HttpClient);
  readonly user = signal<{ id: number; name: string; role: string } | null>(null);
  async restore(): Promise<void> {
    const response = await firstValueFrom(
      this.http.get<{ user: { id: number; name: string; role: string } | null }>('/api/session'),
    );
    this.user.set(response.user);
  }
  async login(username: string, password: string): Promise<void> {
    await firstValueFrom(this.http.get('/sanctum/csrf-cookie'));
    const response = await firstValueFrom(
      this.http.post<{ user: { id: number; name: string; role: string } }>('/api/session', {
        username,
        password,
      }),
    );
    this.user.set(response.user);
  }
  async logout(): Promise<void> {
    await firstValueFrom(this.http.delete('/api/session'));
    this.user.set(null);
  }
}
