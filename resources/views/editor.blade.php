@section('page.title', 'Конструктор')

@push('styles')
    @vite(['resources/css/custom/orgchart.css'])
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
@endpush

@push('js')
    @if($schemaHashId)
    <script src="/js/chart/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const mode = urlParams.get('mode');

            orgChart = new OrgChart('org-chart', {
                mode: mode === 'view' ? 'view' : 'edit',
                schemaId: "{{ $schemaHashId }}"
            }).load();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    @endif
@endpush

<x-app-layout>
    <div class="row">
        @if($schemaHashId)
            <div id="org-chart" class="text-dark"></div>
        @else
            <div class="empty-state">
                <h2>У вас еще нет схемы</h2>
                <p>Создайте свою первую организационную схему</p>
                <button id="oc-btn-new-schema" class="btn btn-primary">Создать схему</button>
            </div>
            <script>
                document.getElementById('oc-btn-new-schema').addEventListener('click', function() {
                    fetch('/api/schemas/create', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.schema && data.schema.id) {
                                window.location.href = '/editor';
                            }
                        });
                });
            </script>
        @endif
    </div>
</x-app-layout>
