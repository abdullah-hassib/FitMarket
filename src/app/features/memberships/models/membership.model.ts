
export interface MembershipPlan {
  id: string;
  name: string;
  priceEGP: number;
  durationMonths: number;
  benefits: string[];
}

export type MembershipStatus =
  | 'pending'
  | 'active'
  | 'expired'
  | 'cancelled';

export interface MembershipSubscription {
  id: string;
  planId: string;
  priceEGP: number;
  durationMonths: number;
  status: MembershipStatus;
  canCancel: boolean;
  createdAt: string;
  startDate: string | null;
  endDate: string | null;
  cancelledAt: string | null;
}
