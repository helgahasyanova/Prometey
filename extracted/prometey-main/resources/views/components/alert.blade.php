@props([
  'type' => null,
  'message' => null,
])

@php($class = match ($type) {
  'success' => 'text-green-950 bg-green-400',
  'caution' => 'text-yellow-950 bg-yellow-400',
  'warning' => 'text-red-950 bg-red-400',
  default => 'text-white bg-primary',
})

<div {{ $attributes->merge(['class' => "px-2 py-1 {$class}"]) }}>
  {!! $message ?? $slot !!}
</div>
