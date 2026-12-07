import { Component, OnInit, inject, signal } from '@angular/core';
import { Auth } from '../../../core/auth/auth';
import { normalizeHttpError } from '../../../core/http/api-error';
import { UserRole } from '../../../models/user.model';
import { ManagedUser, UserManagementService } from './user-management.service';

@Component({
  selector: 'app-user-management',
  templateUrl: './user-management.html',
  styleUrl: './user-management.css',
})
export class UserManagement implements OnInit {
  readonly auth = inject(Auth);
  private readonly service = inject(UserManagementService);

  readonly users = signal<ManagedUser[]>([]);
  readonly loading = signal(true);
  readonly busyId = signal<number | null>(null);
  readonly error = signal('');
  readonly message = signal('');

  ngOnInit(): void { void this.reload(); }

  async reload(): Promise<void> {
    this.loading.set(true);
    this.error.set('');
    try {
      this.users.set(await this.service.list());
    } catch (err) {
      this.error.set(normalizeHttpError(err).message);
    } finally {
      this.loading.set(false);
    }
  }

  async changeRole(user: ManagedUser, role: string): Promise<void> {
    if (this.busyId() !== null || user.role === role) return;
    if (!['admin', 'accountant', 'trainee'].includes(role)) return;
    this.busyId.set(user.id);
    this.error.set('');
    this.message.set('');
    try {
      const updated = await this.service.updateRole(user.id, role as UserRole);
      this.users.update(users => users.map(item => item.id === user.id ? updated : item));
      this.message.set(`Updated ${user.username}'s role to ${role}.`);
    } catch (err) {
      this.error.set(normalizeHttpError(err).message);
    } finally {
      this.busyId.set(null);
    }
  }

  async deleteUser(user: ManagedUser): Promise<void> {
    if (this.busyId() !== null || user.id === this.auth.currentUser()?.id) return;
    if (!window.confirm(`Delete account "${user.username}"? This action cannot be undone. Accounts with payment or order history cannot be deleted.`)) return;
    this.busyId.set(user.id);
    this.error.set('');
    this.message.set('');
    try {
      await this.service.remove(user.id);
      this.users.update(users => users.filter(item => item.id !== user.id));
      this.message.set(`Deleted account ${user.username}.`);
    } catch (err) {
      this.error.set(normalizeHttpError(err).message);
    } finally {
      this.busyId.set(null);
    }
  }
}
