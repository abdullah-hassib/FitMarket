import { TestBed } from '@angular/core/testing';
import { UserManagement } from './user-management';
import { UserManagementService, ManagedUser } from './user-management.service';
import { Auth } from '../../../core/auth/auth';
import { UserRole } from '../../../models/user.model';

describe('UserManagement', () => {
  const accounts: ManagedUser[] = [
    { id: 1, username: 'admin', name: 'Demo Admin', email: 'admin@example.test', role: 'admin' },
    { id: 2, username: 'trainee', name: 'Demo Trainee', email: 'trainee@example.test', role: 'trainee' },
  ];
  let updated: { id: number; role: UserRole } | null;
  const service = {
    list: async (): Promise<ManagedUser[]> => accounts.map(account => ({ ...account })),
    updateRole: async (id: number, role: UserRole): Promise<ManagedUser> => {
      updated = { id, role };
      return { ...accounts.find(account => account.id === id)!, role };
    },
    remove: async (_id: number): Promise<void> => undefined,
  };
  const auth = { currentUser: () => accounts[0] };

  beforeEach(async () => {
    updated = null;
    await TestBed.configureTestingModule({
      imports: [UserManagement],
      providers: [
        { provide: UserManagementService, useValue: service },
        { provide: Auth, useValue: auth },
      ],
    }).compileComponents();
  });

  it('lists accounts with role selectors and protects current admin', async () => {
    const fixture = TestBed.createComponent(UserManagement);
    fixture.detectChanges();
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelectorAll('tbody tr').length).toBe(2);
    expect(fixture.nativeElement.querySelectorAll('select')[0].disabled).toBe(true);
    expect(fixture.nativeElement.querySelectorAll('button.delete-btn')[0].disabled).toBe(true);
  });

  it('updates roles through the API service without changing other accounts', async () => {
    const fixture = TestBed.createComponent(UserManagement);
    fixture.detectChanges();
    await fixture.whenStable();
    await fixture.componentInstance.changeRole(accounts[1], 'accountant');
    expect(updated).toEqual({ id: 2, role: 'accountant' });
    expect(fixture.componentInstance.users()[1].role).toBe('accountant');
    expect(fixture.componentInstance.users()[0].role).toBe('admin');
  });
});
