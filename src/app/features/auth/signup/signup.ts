
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Auth } from '../../../core/auth/auth';

@Component({
  selector: 'app-signup',
  imports: [FormsModule, RouterLink],
  templateUrl: './signup.html',
  styleUrl: './signup.css'
})
export class Signup {
  readonly auth = inject(Auth);

  username = '';
  name = '';
  email = '';
  password = '';

  readonly errorMessage = signal('');
  readonly registered = signal(false);

  async onSubmit(): Promise<void> {
    if (this.auth.busy()) return;
    this.errorMessage.set('');

    const error = await this.auth.signup({
      username: this.username,
      name: this.name,
      email: this.email,
      password: this.password
    });

    if (error) {
      this.errorMessage.set(error);
      return;
    }

    this.password = '';
    this.registered.set(true);
  }
}
