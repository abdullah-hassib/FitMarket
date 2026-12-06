import { HttpClient } from '@angular/common/http';
import { computed, inject, Injectable, signal } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { Product } from '../../../models/product.model';
import { apiOptions, initializeCsrf } from '../../../core/http/api-options';

@Injectable({ providedIn: 'root' })
export class ProductService {
  private readonly http = inject(HttpClient);
  private readonly catalog = signal<Product[]>([]);
  readonly products = this.catalog.asReadonly();
  readonly lowStockProducts = computed(() => this.products().filter(product => product.stock <= 5));
  readonly error = signal('');

  async reload(): Promise<void> {
    this.error.set('');
    try {
      const { data } = await firstValueFrom(this.http.get<{ data: Product[] }>('/api/shop/products', apiOptions));
      this.catalog.set(data);
    } catch {
      this.error.set('Could not load the shop catalog. Try again.');
    }
  }

  getProductById(id: number): Product | undefined {
    return this.products().find(product => product.id === id);
  }

  async save(product: Product, expectedStock: number | null): Promise<void> {
    await initializeCsrf(this.http);
    const { id, ...fields } = product;
    const request = expectedStock === null
      ? this.http.post('/api/shop/products', fields, apiOptions)
      : this.http.put(`/api/shop/products/${id}`, { ...fields, expectedStock }, apiOptions);
    await firstValueFrom(request);
    await this.reload();
  }

  async deleteProduct(id: number): Promise<void> {
    await initializeCsrf(this.http);
    await firstValueFrom(this.http.delete(`/api/shop/products/${id}`, apiOptions));
    await this.reload();
  }
}
