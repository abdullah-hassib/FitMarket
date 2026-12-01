import { Injectable, computed, inject, signal } from '@angular/core';
import {
  Router,
  NavigationStart,
  NavigationEnd,
  NavigationCancel,
  NavigationError,
} from '@angular/router';
export type Metric = {
  name: 'fm_route_load' | 'fm_api_request' | 'fm_finance_save';
  value: number;
  group: string;
  failed: 0 | 1;
};
export function routeGroup(url: string): string {
  const path = url.split(/[?#]/)[0];
  if (path === '/' || path === '') return 'home';
  return (
    [
      'budgets',
      'shop',
      'memberships',
      'payroll',
      'login',
      'signup',
      'profile',
      'student-fees',
    ].find((p) => path === '/' + p || path.startsWith('/' + p + '/')) ?? 'other'
  );
}
export const privacyOptions = {
  dom: {
    textSanitizer: true,
    inputSanitizer: true,
    imageSanitizer: true,
    hideSelectors: ['[data-private]', 'input', 'textarea', 'select'],
    disablePageTitles: true,
  },
  network: { isEnabled: false },
  console: { isEnabled: false },
  shouldCaptureIP: false,
  browser: {
    urlSanitizer: (url: string) => {
      try {
        return new URL(url).origin + '/' + routeGroup(new URL(url).pathname);
      } catch {
        return '/other';
      }
    },
  },
};
@Injectable({ providedIn: 'root' })
export class PerformanceMetrics {
  private readonly router = inject(Router);
  readonly samples = signal<Metric[]>([]);
  readonly diagnostics = signal(false);
  readonly connection = signal('Local metrics only');
  readonly requests = signal(0);
  readonly failures = signal(0);
  readonly errorRate = computed(() =>
    this.requests() ? (this.failures() / this.requests()) * 100 : 0,
  );
  private sink?: (name: string, properties: { [key: string]: string | number }) => void;
  private started = false;
  record(metric: Metric): void {
    if (!Number.isFinite(metric.value) || metric.value < 0) return;
    const sample = { ...metric, value: Math.round(metric.value * 100) / 100 };
    this.samples.update((rows) => [...rows.slice(-99), sample]);
    if (sample.name === 'fm_api_request') {
      this.requests.update((n) => n + 1);
      this.failures.update((n) => n + sample.failed);
    }
    try {
      this.sink?.(sample.name, { value: sample.value, group: sample.group, failed: sample.failed });
    } catch {
      /* Telemetry must never break the app. */
    }
  }
  startSave(): (failed: boolean) => void {
    const start = performance.now();
    let done = false;
    return (failed) => {
      if (!done) {
        done = true;
        this.record({
          name: 'fm_finance_save',
          value: performance.now() - start,
          group: 'finance',
          failed: failed ? 1 : 0,
        });
      }
    };
  }
  async start(): Promise<void> {
    if (this.started) return;
    this.started = true;
    const starts = new Map<number, number>();
    this.router.events.subscribe((event) => {
      if (event instanceof NavigationStart) starts.set(event.id, performance.now());
      if (event instanceof NavigationCancel || event instanceof NavigationError)
        starts.delete(event.id);
      if (event instanceof NavigationEnd) {
        const start = starts.get(event.id);
        starts.delete(event.id);
        if (start === undefined) return;
        requestAnimationFrame(() =>
          requestAnimationFrame(() =>
            this.record({
              name: 'fm_route_load',
              value: performance.now() - start,
              group: routeGroup(event.urlAfterRedirects),
              failed: 0,
            }),
          ),
        );
      }
    });
    try {
      const response = await fetch('/telemetry-config.json');
      if (!response.ok) return;
      const config = await response.json();
      this.diagnostics.set(config.diagnostics === true);
      if (
        config.enabled !== true ||
        typeof config.appId !== 'string' ||
        !/^[a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+$/.test(config.appId)
      )
        return;
      const { default: LogRocket } = await import('logrocket');
      LogRocket.init(config.appId, { ...privacyOptions, release: 'm2-finance' });
      this.sink = (name, properties) => LogRocket.track(name, properties);
      this.connection.set('LogRocket configured (verify delivery in dashboard)');
    } catch {
      this.connection.set('Telemetry unavailable; local metrics remain active');
    }
  }
}
