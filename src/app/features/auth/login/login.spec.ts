import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { Login } from './login';
import { provideRouter, Router, UrlTree } from '@angular/router';

describe('Login', () => {
  let component: Login;
  let fixture: ComponentFixture<Login>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [Login],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();

    fixture = TestBed.createComponent(Login);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('redirects to home after successful login and stays on login after failure', async () => {
    const router = TestBed.inject(Router);
    const auth = component.auth;
    const originalLogin = auth.login;
    const originalNavigate = router.navigateByUrl;
    const visited: string[] = [];
    try {
      auth.login = async () => null;
      router.navigateByUrl = async (url: string | UrlTree) => { visited.push(url.toString()); return true; };
      await component.onSubmit();
      expect(visited).toEqual(['/']);
      auth.login = async () => 'Invalid username or password.';
      await component.onSubmit();
      expect(visited).toEqual(['/']);
      expect(component.errorMessage()).toBe('Invalid username or password.');
    } finally {
      auth.login = originalLogin;
      router.navigateByUrl = originalNavigate;
    }
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
