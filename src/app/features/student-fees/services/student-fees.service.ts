import { Injectable, signal } from '@angular/core';
import { PaymentRecord } from '../models/invoice.model';

@Injectable({ providedIn: 'root' })
export class StudentFeesService {
  // The existing demo budget still reads this historical snapshot.
  readonly payments = signal<PaymentRecord[]>(this.loadLegacyPayments()).asReadonly();

  private loadLegacyPayments(): PaymentRecord[] {
    try {
      const stored = localStorage.getItem('fitmarket_student_fees_v1');
      const data = stored ? JSON.parse(stored) : null;
      return Array.isArray(data?.payments) ? data.payments : [];
    } catch {
      return [];
    }
  }
}
