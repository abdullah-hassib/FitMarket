Hello {{ $memberName }},

Your FitMarket membership is active!

Membership: {{ $planName }}
Duration: {{ $durationMonths }} {{ $durationMonths === 1 ? 'month' : 'months' }}
Simulated payment: EGP {{ number_format($amountCents / 100, 2) }}

You can view your membership and invoice in FitMarket under Memberships and My Fees.

This is a confirmation of a simulated payment. No real money was charged.

FitMarket Team
