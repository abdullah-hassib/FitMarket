import { HttpClient, httpResource } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { Auth } from '../../../core/auth/auth';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';
import { SaleRecord } from '../../../models/sale.model';
import { Cart } from './cart';
import { ProductService } from './product';

const pendingCheckoutKey = 'fitmarket.shop.pending-checkout.v1';

@Injectable({ providedIn: 'root' })
export class Sales {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(Auth);
  private readonly cart = inject(Cart);
  private readonly products = inject(ProductService);
  private attempt = this.restoreAttempt();

  readonly history = httpResource<{ data: SaleRecord[] }>(() =>
    this.auth.currentUser() ? { url: '/api/shop/orders', ...apiOptions } : undefined,
  );

  getMyOrders(): SaleRecord[] {
    return this.history.hasValue() ? this.history.value().data : [];
  }

  getSaleById(id: number): SaleRecord | undefined {
    return this.getMyOrders().find(order => order.id === id);
  }

  async completeSale(method: string): Promise<SaleRecord> {
    const user = this.auth.currentUser();
    if (!user) throw new Error('Sign in before checking out.');
    const items = [...this.cart.items()].sort((a, b) => a.productId - b.productId);
    const signature = JSON.stringify([user.id, items, method]);
    if (this.attempt?.signature !== signature) {
      this.attempt = { signature, key: crypto.randomUUID() };
      this.persistAttempt();
    }
    const checkoutKey = this.attempt.key;

    await initializeCsrf(this.http);
    if (this.auth.currentUser() !== user) throw new Error('Your session changed. Sign in before checking out.');
    const { data } = await firstValueFrom(this.http.post<{ data: SaleRecord }>(
      '/api/shop/orders', { checkoutKey, method, items }, apiOptions,
    ));
    if (this.auth.currentUser() === user) {
      const unchanged = signature === JSON.stringify([user.id, [...this.cart.items()].sort((a, b) => a.productId - b.productId), method]);
      if (unchanged) this.cart.clearCart();
      this.attempt = undefined;
      this.persistAttempt();
      this.history.set({ data: [data, ...this.getMyOrders().filter(order => order.id !== data.id)] });
      this.history.reload();
    }
    void this.products.reload();
    return data;
  }

  private restoreAttempt(): { signature: string; key: string } | undefined {
    try {
      const value = JSON.parse(sessionStorage.getItem(pendingCheckoutKey) ?? 'null');
      if (typeof value?.signature === 'string' && typeof value?.key === 'string'
        && /^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(value.key)) return value;
    } catch {
      // Browser storage can be unavailable. In-memory retries still reuse the key.
    }
    return undefined;
  }

  private persistAttempt(): void {
    try {
      if (this.attempt) sessionStorage.setItem(pendingCheckoutKey, JSON.stringify(this.attempt));
      else sessionStorage.removeItem(pendingCheckoutKey);
    } catch {
      // The server verifies the key and owns all order data.
    }
  }
}
