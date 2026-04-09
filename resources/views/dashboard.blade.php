@section('page.title', 'Главная страница')

@push('styles')
    @vite(['resources/css/custom/orgchart.css'])
@endpush

@push('js')
    @if($schemaHashId)
    <script src="/js/chart/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new OrgChart('org-chart', {
                mode: 'view',
                schemaId: "{{ $schemaHashId }}"
            }).load();
        });
    </script>
    @endif
@endpush

<x-app-layout>
    <div class="row">
        @if($schemaHashId)
        <div id="org-chart" class="text-dark"></div>
        @else
            <p>У Вас нет пока опубликованой схемы.</p>
        @endif
    </div>
</x-app-layout>
