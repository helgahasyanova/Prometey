@php($service = $serviceData())
@php($block = $faq ?? ($service['faq'] ?? []))

{{-- «Вопросы и ответы». Аудитория: обе, ближе к вдумчивому выбору — добивает
     оставшиеся вопросы. Заголовок приходит из данных, а не из шаблона, поэтому
     у каждой услуги он свой. Данные: $service['faq'] (per-service). Пусто -> блок скрыт. --}}
@if (! blank($block))
  {{-- Свой `.site-container`: блок самодостаточен, а вертикальный ритм
       приходит от `gap` страницы (single-service.blade.php). --}}
  <section class="site-container flex flex-col gap-8">
    <x-section-heading :tag="$block['tag'] ?? null" :title="$block['title'] ?? null" align="left" />

    <x-accordion :items="$block['items'] ?? []" />
  </section>
@endif
