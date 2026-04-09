@section('page.title', 'Как пользоваться')

<x-app-layout>
    <x-slot name="pageActions">
        <a href="#" class="btn btn-primary">
            Скачать инструкцию
        </a>
    </x-slot>
    <div class="row">
        @foreach($posts as $post)
            <div class="col-lg-4">
                <div class="card stretch stretch-full">
                    <div class="card-body">
                        <img src="#" alt="">
                        <div class="mb-2">
                            <a href="{{ $post->url }}" class="mb-1 d-block">{{ $post->title }}</a>
                            <span href="javascript:void(0);" class="fs-11 fw-normal text-uppercase text-muted d-block">{{ $post->published_at->format('d.m.Y H:i') }}</span>
                        </div>
                        <p class="text-muted">{{ \Illuminate\Support\Str::limit($post->content, 150) }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mb-3">{{ $posts->links() }}</div>
</x-app-layout>
