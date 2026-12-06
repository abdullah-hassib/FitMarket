import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Auth } from '../../../core/auth/auth';
import { Sales } from './sales';
import { Cart } from './cart';
import { provideShopTestCatalog } from './shop-test-catalog';

describe('Sales', () => {
  it('sends only item quantities and the fictional method, preserving the retry key', async () => {
    localStorage.removeItem('fitmarket.shop.cart.v1');
    TestBed.configureTestingModule({ providers: [
      provideHttpClient(), provideHttpClientTesting(), provideShopTestCatalog(),
      { provide: Auth, useValue: { currentUser: signal({ id: 7 }) } },
    ] });
    const sales = TestBed.inject(Sales);
    const cart = TestBed.inject(Cart);
    const http = TestBed.inject(HttpTestingController);
    cart.addItem(1, 2);

    const first = sales.completeSale('test-visa').catch(() => null);
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const original = http.expectOne({ url: '/api/shop/orders', method: 'POST' });
    const { checkoutKey } = original.request.body;
    expect(original.request.body).toEqual({ checkoutKey, method: 'test-visa', items: [{ productId: 1, quantity: 2 }] });
    original.flush({}, { status: 500, statusText: 'Unavailable' });
    expect(await first).toBeNull();
    expect(cart.itemCount()).toBe(2);
    expect(sessionStorage.getItem('fitmarket.shop.pending-checkout.v1')).toContain(checkoutKey);

    const retry = sales.completeSale('test-visa');
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const second = http.expectOne({ url: '/api/shop/orders', method: 'POST' });
    expect(second.request.body.checkoutKey).toBe(checkoutKey);
    second.flush({ data: { id: 22 } });
    expect((await retry).id).toBe(22);
    expect(cart.itemCount()).toBe(0);
    expect(sessionStorage.getItem('fitmarket.shop.pending-checkout.v1')).toBeNull();
    TestBed.tick();
    http.expectOne({ url: '/api/shop/orders', method: 'GET' }).flush({ data: [{ id: 22 }] });
    http.verify();
  });
});
