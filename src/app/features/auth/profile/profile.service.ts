import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';
import { Feedback } from '../../../shared/services/feedback';
import { ProfileUpsertPayload, UserProfile } from './profile.model';

@Injectable({ providedIn: 'root' })
export class ProfileService {
  private readonly http = inject(HttpClient);
  private readonly feedback = inject(Feedback);

  getProfile(id: number): Promise<UserProfile> {
    return firstValueFrom(this.http.get<UserProfile>(`/api/profiles/${id}`, apiOptions));
  }

  async createProfile(userId: number, payload: ProfileUpsertPayload): Promise<UserProfile> {
    await initializeCsrf(this.http);
    const profile = await firstValueFrom(this.http.post<UserProfile>('/api/profiles', { userId, ...payload }, apiOptions));
    this.feedback.success('Profile created.');
    return profile;
  }

  async updateProfile(id: number, payload: ProfileUpsertPayload): Promise<UserProfile> {
    await initializeCsrf(this.http);
    const profile = await firstValueFrom(this.http.put<UserProfile>(`/api/profiles/${id}`, payload, apiOptions));
    this.feedback.success('Profile updated.');
    return profile;
  }

  async deleteProfile(id: number): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.delete(`/api/profiles/${id}`, apiOptions));
    this.feedback.success('Profile deleted.');
  }
}
