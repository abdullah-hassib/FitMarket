import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { UserRole } from '../../../models/user.model';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';

export interface ManagedUser {
  id: number;
  username: string;
  name: string;
  email: string;
  role: UserRole;
  created_at?: string;
}
interface UsersResponse { data: ManagedUser[]; }
interface UserResponse { data: ManagedUser; }

@Injectable({ providedIn: 'root' })
export class UserManagementService {
  private readonly http = inject(HttpClient);

  async list(): Promise<ManagedUser[]> {
    return (await firstValueFrom(this.http.get<UsersResponse>('/api/admin/users', apiOptions))).data;
  }
  async updateRole(id: number, role: UserRole): Promise<ManagedUser> {
    await initializeCsrf(this.http);
    return (await firstValueFrom(this.http.patch<UserResponse>(`/api/admin/users/${id}/role`, { role }, apiOptions))).data;
  }
  async remove(id: number): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.delete(`/api/admin/users/${id}`, apiOptions));
  }
}
