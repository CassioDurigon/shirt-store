@extends('layouts.app')
@section('title','Vista a sua paixão')
@section('content')
@if($featured->isNotEmpty())<section class="mb-5"><div class="d-flex justify-content-between align-items-end mb-4"><div><p class="eyebrow">Escolhas da casa</p><h2 class="display-6 fw-semibold mb-0">Em destaque</h2></div><a href="{{ route('catalog') }}">Ver coleção <i class="bi bi-arrow-right"></i></a></div><div class="row g-4">@foreach($featured as $product)<div class="col-6 col-lg-3"><x-product-card :product="$product"/></div>@endforeach</div></section>@endif
<section id="tipos" class="py-4 mb-5"><p class="eyebrow">Seu futebol, seu estilo</p><h2 class="display-6 fw-semibold mb-4">Encontre seu lugar no jogo.</h2><div class="d-flex flex-wrap gap-3">@foreach($types as $type)<a class="btn btn-lg glass-card" href="{{ route('catalog',['product_type_id'=>$type->id]) }}">{{ $type->name }} <i class="bi bi-arrow-up-right ms-3"></i></a>@endforeach</div></section>
@if(trim($importantInfo) !== '')
<section class="surface p-4 p-md-5" aria-labelledby="important-info-title">
    <h2 id="important-info-title" class="display-6 fw-semibold mb-4">Informações importantes</h2>
    @foreach(preg_split('/\R\s*\R/u', trim($importantInfo)) as $paragraph)
        <p class="text-muted {{ $loop->last ? 'mb-0' : 'mb-3' }}">{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
</section>
@endif
@endsection
