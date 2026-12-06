import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { ProductService } from './product';

describe('ProductService', () => {
  it('uses only the server catalog and includes the original stock in admin edits', async () => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    const products = TestBed.inject(ProductService);
    const http = TestBed.inject(HttpTestingController);
    const product = { id: 1, name: 'Server product', category: 'Equipment', price: 20, stock: 5 };
    const loading = products.reload();
    http.expectOne('/api/shop/products').flush({ data: [product] });
    await loading;
    expect(products.products()).toEqual([product]);

    const saving = products.save({ ...product, stock: 7 }, 5);
    http.expectOne('/sanctum/csrf-cookie').flush(null);
    await Promise.resolve();
    const request = http.expectOne({ url: '/api/shop/products/1', method: 'PUT' });
    expect(request.request.body.expectedStock).toBe(5);
    request.flush({});
    await Promise.resolve();
    http.expectOne('/api/shop/products').flush({ data: [{ ...product, stock: 7 }] });
    await saving;
    expect(products.getProductById(1)?.stock).toBe(7);
    http.verify();
  });
});
