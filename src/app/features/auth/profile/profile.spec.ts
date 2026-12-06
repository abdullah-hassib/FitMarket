import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { Auth } from '../../../core/auth/auth';
import { Profile } from './profile';

describe('Profile', () => {
  it('uses the account DTO for an empty own profile and saves it through Laravel', async () => {
    const user = { id: 7, name: 'Trainee', email: 'trainee@example.test', role: 'trainee' };
    TestBed.configureTestingModule({ imports: [Profile], providers: [
      provideRouter([]), provideHttpClient(), provideHttpClientTesting(),
      { provide: Auth, useValue: { currentUser: signal(user) } },
    ] });
    const fixture = TestBed.createComponent(Profile);
    const http = TestBed.inject(HttpTestingController);
    fixture.detectChanges();
    http.expectOne('/api/profiles/7').flush({}, { status: 404, statusText: 'Not found' });
    await fixture.whenStable();
    const page = fixture.componentInstance;
    page.startEdit();
    expect(page.formEmail()).toBe(user.email);
    const saving = page.saveProfile();
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const request = http.expectOne({url: '/api/profiles', method: 'POST'});
    expect(request.request.body.userId).toBe(7);
    request.flush({ ...request.request.body, id: 99 });
    await saving;
    expect(page.profile()?.id).toBe(99);
    http.verify();
  });
});
