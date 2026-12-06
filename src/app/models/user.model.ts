
export type UserRole = 'admin' | 'accountant' | 'trainee';

export interface SessionUser {
  id: number;
  username: string;
  name: string;
  email: string;
  role: UserRole;
}
