import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { Auth } from '../../../../core/auth/auth';
import { MembershipSubscription } from '../../../memberships/models/membership.model';
import { MembershipInvoice, MembershipPayment, MembershipRefund } from '../../models/membership-billing.model';
import { StudentFeesPage } from './student-fees-page';

const account = { id: 42, username: 'trainee', name: 'Trainee', email: 'trainee@example.test', role: 'trainee' };
const invoice: MembershipInvoice = {
  id: 'invoice-1', subscriptionId: 'subscription-1', planId: 'basic',
  amountCents: 50000, status: 'unpaid', issuedAt: '2026-12-05T10:00:00Z', canRefund: false,
};
const pending: MembershipSubscription = {
  id: invoice.subscriptionId, planId: 'basic', status: 'pending', priceEGP: 500, durationMonths: 1,
  canCancel: true, createdAt: invoice.issuedAt, startDate: null, endDate: null, cancelledAt: null,
};
const paid: MembershipPayment = { id: 'payment-1', invoiceId: invoice.id, amountCents: 50000, method: 'test-visa', paidAt: invoice.issuedAt };
const refund: MembershipRefund = { id: 'refund-1', paymentId: paid.id, invoiceId: invoice.id, amountCents: 50000, refundedAt: invoice.issuedAt };

describe('StudentFeesPage', () => {
  let fixture: ComponentFixture<StudentFeesPage>;
  let page: StudentFeesPage;
  let http: HttpTestingController;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [StudentFeesPage],
      providers: [
        provideRouter([]), provideHttpClient(), provideHttpClientTesting(),
        { provide: Auth, useValue: { currentUser: signal(account) } },
      ],
    }).compileComponents();
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  function open(): void {
    fixture = TestBed.createComponent(StudentFeesPage);
    page = fixture.componentInstance;
    fixture.detectChanges();
    TestBed.tick();
    http.expectOne('/api/membership-plans').flush({ data: [{ id: 'basic', name: 'Basic' }] });
  }

  async function lists(invoices: MembershipInvoice[] = [], payments: MembershipPayment[] = [], refunds: MembershipRefund[] = [], subscriptions: MembershipSubscription[] = []): Promise<void> {
    TestBed.tick();
    http.expectOne({ url: '/api/invoices', method: 'GET' }).flush({ data: invoices });
    http.expectOne('/api/payments').flush({ data: payments });
    http.expectOne('/api/refunds').flush({ data: refunds });
    http.expectOne('/api/memberships').flush({ data: subscriptions });
    await fixture.whenStable();
    fixture.detectChanges();
  }

  async function csrf(): Promise<void> {
    http.expectOne('/sanctum/csrf-cookie').flush(null, { status: 204, statusText: 'No Content' });
    await Promise.resolve();
  }

  it('shows loading and recovers invoice and payment history after reopening', async () => {
    open();
    expect(fixture.nativeElement.textContent).toContain('Loading billing records');
    await lists([{ ...invoice, status: 'paid' }], [paid]);
    expect(page.payments()).toEqual([paid]);
    fixture.destroy();
    open();
    await lists([{ ...invoice, status: 'paid' }], [paid]);
    expect(fixture.nativeElement.textContent).toContain('test-visa');
    expect(page.invoices()[0].status).toBe('paid');
  });

  it('issues the selected pending invoice using only the subscription ID', async () => {
    open();
    await lists([], [], [], [pending]);
    expect(page.pending()).toEqual([pending]);
    const issuing = page.issue(pending.id);
    await csrf();
    const request = http.expectOne({ url: '/api/invoices', method: 'POST' });
    expect(request.request.body).toEqual({ subscriptionId: pending.id });
    request.flush({ data: invoice }, { status: 201, statusText: 'Created' });
    await issuing;
    await lists([invoice], [], [], [pending]);
    expect(page.pending()).toEqual([]);
    expect(page.message()).toBe('Invoice ready.');
  });

  it('shows decline feedback and reloads the paid record after approval', async () => {
    open();
    await lists([invoice]);
    page.method = 'test-decline';
    const decline = page.pay(invoice.id);
    await csrf();
    const rejected = http.expectOne('/api/invoices/invoice-1/pay');
    expect(rejected.request.body).toEqual({ method: 'test-decline' });
    rejected.flush({ message: 'The simulated payment was declined.' }, { status: 422, statusText: 'Unprocessable Content' });
    await decline;
    expect(page.error()).toContain('declined');
    expect(page.invoices()[0].status).toBe('unpaid');

    page.method = 'test-visa';
    const approve = page.pay(invoice.id);
    await csrf();
    http.expectOne('/api/invoices/invoice-1/pay').flush({ data: paid }, { status: 201, statusText: 'Created' });
    await approve;
    await lists([{ ...invoice, status: 'paid' }], [paid]);
    expect(page.message()).toContain('approved');
    expect(page.payments()).toEqual([paid]);
  });

  it('requests a full eligible refund with no client amount and shows the persisted reversal', async () => {
    open();
    await lists([{ ...invoice, status: 'paid', canRefund: true }], [paid]);
    expect(fixture.nativeElement.textContent).toContain('Request Full Demo Refund');
    const requestRefund = page.refund(invoice.id);
    await csrf();
    const request = http.expectOne('/api/invoices/invoice-1/refund');
    expect(request.request.body).toEqual({});
    request.flush({ data: refund }, { status: 201, statusText: 'Created' });
    await requestRefund;
    await lists([{ ...invoice, status: 'refunded' }], [paid], [refund]);
    expect(page.refunds()).toEqual([refund]);
    expect(page.payments()).toEqual([paid]);
    expect(fixture.nativeElement.textContent).not.toContain('Request Full Demo Refund');
  });

  it('shows an error when billing history cannot load', async () => {
    open();
    http.expectOne('/api/invoices').flush({}, { status: 500, statusText: 'Server Error' });
    http.expectOne('/api/payments').flush({ data: [] });
    http.expectOne('/api/refunds').flush({ data: [] });
    http.expectOne('/api/memberships').flush({ data: [] });
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('Could not load all billing records');
  });
});
