
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ProductService } from '../../services/product';
import { normalizeHttpError } from '../../../../core/http/api-error';
import { Product } from '../../../../models/product.model';

@Component({
  selector: 'app-admin-products',
  imports: [FormsModule],
  templateUrl: './admin-products.html',
  styleUrl: './admin-products.css',
})
export class AdminProducts {
  readonly productService = inject(ProductService);

  readonly editingId = signal<number | null>(null);
  private expectedStock: number | null = null;
  readonly saving = signal(false);
  readonly message = signal('');

  formProduct: Product = this.emptyProduct();

  private emptyProduct(): Product {
    return {
      id: 0,
      name: '',
      category: 'Equipment',
      price: 0,
      stock: 0,
      description: '',
      discountPercent: 0
    };
  }

  editProduct(product: Product): void {
    this.expectedStock = product.stock;
    this.editingId.set(product.id);
    this.formProduct = { ...product };
    this.message.set('');
  }

  resetForm(): void {
    this.expectedStock = null;
    this.editingId.set(null);
    this.formProduct = this.emptyProduct();
    this.message.set('');
  }

  async saveProduct(): Promise<void> {
    if (this.saving()) return;
    this.saving.set(true);
    try {
      await this.productService.save(this.formProduct, this.expectedStock);
      this.resetForm();
      this.message.set("Product saved.");
    } catch (error) {
      this.message.set(normalizeHttpError(error).message);
    } finally {
      this.saving.set(false);
    }
  }

  async deleteProduct(id: number): Promise<void> {
    if (this.saving()) return;
    const confirmed = window.confirm(
      'Are you sure you want to delete this product?'
    );

    if (!confirmed) return;

    this.saving.set(true);
    try {
      await this.productService.deleteProduct(id);
      if (this.editingId() === id) this.resetForm();
      this.message.set("Product deleted.");
    } catch (error) {
      this.message.set(normalizeHttpError(error).message);
    } finally {
      this.saving.set(false);
    }
  }
}
