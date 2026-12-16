/**
 * Полевые Core Web Vitals для разовых проверок.
 *
 * Подключается только по требованию — `?perf=1` на любой странице (см.
 * App\Assets::wantsVitals() и layouts/app.blade.php). Пакет `web-vitals`
 * вместе с attribution-сборкой весит несколько килобайт, поэтому в обычной
 * загрузке его нет вовсе: посетитель не платит ни байтом, ни временем
 * главного потока.
 *
 * Что делает модуль:
 *  - слушает LCP, INP, CLS, FCP и TTFB — attribution-версия вдобавок отдаёт
 *    разбор метрики по частям (для LCP: TTFB, resource load delay,
 *    resource load duration, element render delay; для INP — на какой элемент
 *    и на какую фазу пришлась задержка);
 *  - печатает каждую метрику в консоль;
 *  - складывает всё в `window.__vitals`, чтобы цифры можно было прочитать
 *    программно: `__vitals.metrics`, сводка — `__vitals.table()`.
 *
 * LCP и INP окончательно фиксируются на `visibilitychange`/первом вводе,
 * поэтому промежуточные значения печатаются по ходу (`reportAllChanges`).
 */
import { onCLS, onFCP, onINP, onLCP, onTTFB } from 'web-vitals/attribution';

const store = (window.__vitals = window.__vitals || { metrics: {}, updatedAt: null });

const round = (value) => Math.round(value * 100) / 100;

const report = (metric) => {
  store.metrics[metric.name] = {
    value: round(metric.value),
    rating: metric.rating,
    delta: round(metric.delta),
    attribution: metric.attribution ?? null,
  };
  store.updatedAt = new Date().toISOString();

  console.info(`[vitals] ${metric.name}`, store.metrics[metric.name]);
};

onCLS(report, { reportAllChanges: true });
onFCP(report, { reportAllChanges: true });
onINP(report, { reportAllChanges: true });
onLCP(report, { reportAllChanges: true });
onTTFB(report, { reportAllChanges: true });

store.table = () =>
  console.table(
    Object.fromEntries(
      Object.entries(store.metrics).map(([name, metric]) => [name, { value: metric.value, rating: metric.rating }]),
    ),
  );
