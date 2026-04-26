@props([
    'inputId',
    'value' => null,
    'emptyLabel' => 'Belum dipilih',
])

@php
    $hariLabel = filled($value)
        ? \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat('l')
        : $emptyLabel;
@endphp

<p class="mt-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-700">
    <span class="font-semibold">Hari:</span>
    <span data-hari-preview="{{ $inputId }}">{{ $hariLabel }}</span>
</p>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const formatter = new Intl.DateTimeFormat('id-ID', { weekday: 'long', timeZone: 'Asia/Jakarta' });

                document.querySelectorAll('[data-hari-preview]').forEach(function (preview) {
                    const inputId = preview.dataset.hariPreview;
                    const input = document.getElementById(inputId);

                    if (!input) {
                        return;
                    }

                    const emptyLabel = preview.dataset.emptyLabel || 'Belum dipilih';

                    const renderDay = function () {
                        if (!input.value) {
                            preview.textContent = emptyLabel;
                            return;
                        }

                        const date = new Date(input.value + 'T00:00:00');

                        if (Number.isNaN(date.getTime())) {
                            preview.textContent = emptyLabel;
                            return;
                        }

                        preview.textContent = formatter.format(date);
                    };

                    renderDay();
                    input.addEventListener('input', renderDay);
                    input.addEventListener('change', renderDay);
                });
            });
        </script>
    @endpush
@endonce
