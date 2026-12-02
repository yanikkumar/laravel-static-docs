@props([
    'slug',
    'label' => 'Docs',
    'class' => 'btn btn-outline-info font-weight-bold shadow-sm',
])

<a href="{{ route('static-docs.show', $slug) }}" target="_blank" {{ $attributes->merge(['class' => $class]) }}>
    <i class="fa fa-circle-question mr-1"></i> {{ $label }}
</a>
