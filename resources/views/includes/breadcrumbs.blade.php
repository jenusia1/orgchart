@unless ($breadcrumbs->isEmpty())
<ul class="breadcrumb">
    @foreach ($breadcrumbs as $breadcrumb)
        @if (!is_null($breadcrumb->url) && !$loop->last)
            <li class="breadcrumb-item">
                <a href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</a>
            </li>
        @else
            <li class="breadcrumb-item active" aria-current="page">
                {{ $breadcrumb->title }}
            </li>
        @endif
    @endforeach
</ul>
@endunless
