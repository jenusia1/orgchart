@section('page.title', $post->title)

<x-app-layout>
    <div class="row">
        <div class="card stretch stretch-full">
            <div class="card-header">
                <h5 class="card-title">{{ $post->title }}</h5>
            </div>
            <div class="card-body">
                {{ $post->content }}
            </div>
        </div>
    </div>
</x-app-layout>
