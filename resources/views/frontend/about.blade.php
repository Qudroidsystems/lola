@extends('frontend.master')
@section('title', 'Our story')
@section('content')
<section class="hero">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-eyebrow">Our story</span>
                <h1>Elegance rooted in Nigerian craftsmanship.</h1>
                <p class="lead">From a love of bead-making in 2010 to a registered handicraft enterprise — every piece is still made by hand.</p>
            </div>
            <div class="col-lg-6"><div class="hero-img" style="aspect-ratio:5/4"><img src="{{ asset('ruby/ruby/assets/img/about-image.jpeg') }}" alt=""></div></div>
        </div>
    </div>
</section>
<section class="section">
    <div class="container" style="max-width:820px">
        <p class="fs-5" style="line-height:1.8">{{ $storeName }} was born from a deep passion for bead-making in the vibrant heart of Nigeria. It began in 2010, when our founder started crafting intricate, handmade pieces inspired by tradition, beauty and personal expression.</p>
        <p style="line-height:1.8" class="text-muted">A journey abroad in 2015 broadened our creative vision. Returning with fresh inspiration, we dove fully into the craft in 2017, honing skills and perfecting designs that blend timeless elegance with modern sophistication. In 2020 we registered as LT Handicraft Enterprise — a commitment to quality, authenticity and empowering women through exquisite accessories.</p>
        <p style="line-height:1.8" class="text-muted">Today, each piece is handcrafted with love using premium materials — necklaces, earrings and more that tell a story of resilience, creativity and royal charm.</p>
        <div class="row g-4 mt-4">
            <div class="col-md-6"><div class="card-soft h-100"><h4 class="font-serif">Our mission</h4><p class="text-muted mb-0">To craft exquisite handmade beaded jewellery that celebrates Nigerian heritage, empowering women with timeless pieces that make every wearer feel like royalty.</p></div></div>
            <div class="col-md-6"><div class="card-soft h-100"><h4 class="font-serif">Our vision</h4><p class="text-muted mb-0">To become a globally recognised brand that preserves Nigerian bead-making traditions and inspires confidence and cultural pride in women worldwide.</p></div></div>
        </div>
    </div>
</section>
<section class="section bg-cream">
    <div class="container">
        <div class="section-head"><h2>Craftsmanship in action</h2></div>
        <div class="row g-3">
            @foreach(range(1, 6) as $i)
                <div class="col-6 col-md-4"><div class="rounded-4 overflow-hidden" style="aspect-ratio:1"><img src="{{ asset('ruby/ruby/assets/img/craft' . $i . '.jpg') }}" class="w-100 h-100" style="object-fit:cover" alt="" loading="lazy"></div></div>
            @endforeach
        </div>
        <div class="text-center mt-5"><a href="{{ route('shop') }}" class="btn btn-ink btn-lg">Shop the collection</a></div>
    </div>
</section>
@endsection
