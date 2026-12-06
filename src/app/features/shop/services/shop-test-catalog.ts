import { signal } from '@angular/core';
import { Product } from '../../../models/product.model';
import { ProductService } from './product';

export function provideShopTestCatalog() {
  const products = signal<Product[]>([
    { id: 1, name: 'Adjustable Dumbbell', category: 'Equipment', price: 2500, stock: 10 },
    { id: 2, name: 'Gym Training Shirt', category: 'Sportswear', price: 650, stock: 20 },
    { id: 3, name: 'Whey Protein', category: 'Supplements', price: 2200, stock: 5 },
    { id: 4, name: 'Training Plan', category: 'Training Plans', price: 900, stock: 0 },
  ]);
  return { provide: ProductService, useValue: {
    products, error: signal(''), getProductById: (id: number) => products().find(p => p.id === id),
    lowStockProducts: () => products().filter(row => row.stock <= 5),
    save: async (product: Product, expectedStock: number | null) => {
      if (!product.name) throw new Error('Invalid product');
      if (expectedStock === null) products.update(rows => [...rows, { ...product, id: 5 }]);
      else products.update(rows => rows.map(row => row.id === product.id ? product : row));
    },
    reload: async () => {},
  } };
}
