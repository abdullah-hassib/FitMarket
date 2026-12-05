export interface MembershipInvoice {
  id: string;
  subscriptionId: string;
  planId: string;
  amountCents: number;
  status: 'unpaid' | 'paid' | 'void' | 'refunded';
  issuedAt: string;
  canRefund: boolean;
}

export type TestPaymentMethod = 'test-visa' | 'test-mastercard' | 'test-decline';

export interface MembershipPayment {
  id: string;
  invoiceId: string;
  amountCents: number;
  method: TestPaymentMethod;
  paidAt: string;
}

export interface MembershipRefund {
  id: string;
  paymentId: string;
  invoiceId: string;
  amountCents: number;
  refundedAt: string;
}
