
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { Auth } from '../../../core/auth/auth';

@Component({
  selector: 'app-login',
  imports: [FormsModule],
  templateUrl: './login.html',
  styleUrl: './login.css'
})
export class Login {
  readonly auth = inject(Auth);
  private readonly router = inject(Router);

  username = '';
  password = '';
  readonly errorMessage = signal('');

  async onSubmit(): Promise<void> {
    if (this.auth.busy()) return;
    this.errorMessage.set('');
    const error = await this.auth.login(this.username, this.password);
    this.password = '';
    this.errorMessage.set(error ?? '');
    if (!error) await this.router.navigateByUrl('/');
  }
}
