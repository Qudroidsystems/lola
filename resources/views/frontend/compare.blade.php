@extends('frontend.master')
@section('title', 'Compare')
@section('content')
<section class="page-hero"><div class="container"><h1>Compare</h1></div></section>
<section class="section-sm">
    <div class="container">
        @if($products->isEmpty())
            <div class="empty-box"><i class="ri-scales-3-line"></i><h4 class="font-serif mt-2">No products to compare</h4><a href="{{ route('shop') }}" class="btn btn-ink mt-2">Browse the shop</a></div>
        @else
            <div class="table-responsive card-soft p-0">
                <table class="table align-middle mb-0">
                    <tr><th></th>@foreach($products as $p)<td class="text-center"><a href="{{ route('shop.show', $p) }}"><img src="{{ $p->image_url }}" style="width:140px;height:170px;object-fit:cover;border-radius:14px" alt=""><div class="fw-semibold mt-2">{{ $p->name }}</div></a></td>@endforeach</tr>
                    <tr><th>Price</th>@foreach($products as $p)<td class="text-center fw-bold">{{ money($p->price) }}</td>@endforeach</tr>
                    <tr><th>Availability</th>@foreach($products as $p)<td class="text-center">{{ $p->stock > 0 ? 'In stock' : 'Sold out' }}</td>@endforeach</tr>
                    <tr><th>Category</th>@foreach($products as $p)<td class="text-center small">{{ $p->categories->pluck('name')->implode(', ') }}</td>@endforeach</tr>
                    <tr><th>Brand</th>@foreach($products as $p)<td class="text-center small">{{ $p->brands->pluck('name')->implode(', ') ?: '—' }}</td>@endforeach</tr>
                    <tr><th></th>@foreach($products as $p)<td class="text-center">
                        @if($p->stock > 0)<button class="btn btn-ink btn-sm js-add" data-id="{{ $p->id }}">Add to bag</button>@endif
                        <form method="POST" action="{{ route('compare.remove', $p) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-muted">Remove</button></form>
                    </td>@endforeach</tr>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
