import { TestBed } from '@angular/core/testing';
import { UserManagement } from './user-management';
import { UserManagementService, ManagedUser } from './user-management.service';
import { Auth } from '../../../core/auth/auth';

describe('UserManagement', () => {
  const accounts: ManagedUser[] = [
    { id: 1, username: 'admin', name: 'Demo Admin', email: 'admin@example.test', role: 'admin' },
    { id: 2, username: 'trainee', name: 'Demo Trainee', email: 'trainee@example.test', role: 'trainee' },
  ];
  const service = {
    list: jasmine.createSpy('list').and.callFake(async () => accounts.map(x => ({ ...x }))),
    updateRole: jasmine.createSpy('updateRole').and.callFake(async (id: number, role: 'admin'|'accountant'|'trainee') => ({ ...accounts.find(x => x.id === id)!, role })),
    remove: jasmine.createSpy('remove').and.resolveTo(),
  };
  const auth = { currentUser: () => accounts[0] };

  beforeEach(async () => {
    service.list.calls.reset();
    service.updateRole.calls.reset();
    service.remove.calls.reset();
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
    expect(fixture.nativeElement.querySelectorAll('select')[0].disabled).toBeTrue();
    expect(fixture.nativeElement.querySelectorAll('button.delete-btn')[0].disabled).toBeTrue();
  });

  it('updates roles through the API service without changing other accounts', async () => {
    const fixture = TestBed.createComponent(UserManagement);
    fixture.detectChanges();
    await fixture.whenStable();
    await fixture.componentInstance.changeRole(accounts[1], 'accountant');
    expect(service.updateRole).toHaveBeenCalledWith(2, 'accountant');
    expect(fixture.componentInstance.users()[1].role).toBe('accountant');
    expect(fixture.componentInstance.users()[0].role).toBe('admin');
  });
});
