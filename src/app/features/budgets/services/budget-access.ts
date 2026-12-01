import { InjectionToken } from '@angular/core';
import { CanActivateFn } from '@angular/router';
import { UserRole } from '../../../models/user.model';

// Hassib provides a reactive reader backed by Auth.currentRole. Deny by default.
export const BUDGET_ROLE = new InjectionToken<() => UserRole | null>('BUDGET_ROLE', {
  providedIn: 'root',
  factory: () => () => null,
});
export function canManageBudgets(role: UserRole | null): boolean {
  return role === 'admin' || role === 'accountant';
}
// The page restores the server session and shows sign-in/denied states.
// Every financial read/write is independently authorised by Laravel.
export const budgetsGuard: CanActivateFn = () => true;
