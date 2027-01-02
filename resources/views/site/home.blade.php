@extends('site.layout')
@php
    use App\Support\Site;

    // Kumpulkan foto nyata dari gallery & background untuk fanned cards, bento, dan marquee
    $photoPool = collect();
    if (!empty($gallery)) {
        foreach ($gallery as $g) {
            if (!empty($g->image_url)) {
                $photoPool->push(['url' => $g->image_url, 'label' => $g->title ?? 'Snap Fun']);
            }
        }
    }
    if (!empty($backgrounds)) {
        foreach ($backgrounds as $bg) {
            $bgImg = method_exists($bg, 'getFirstMediaUrl') ? $bg->getFirstMediaUrl('image') : ($bg->image_url ?? null);
            if ($bgImg) {
                $photoPool->push(['url' => $bgImg, 'label' => $bg->name ?? 'Background']);
            }
        }
    }
    $fallbackPhotos = [
        ['url' => asset('img/group(1).png'), 'label' => 'Self Photo'],
        ['url' => asset('img/group(2).png'), 'label' => 'Bestie Shoot'],
        ['url' => asset('img/group(3).png'), 'label' => 'Studio Moment'],
        ['url' => asset('img/group(4).png'), 'label' => 'Snap Fun Booth'],
        ['url' => asset('img/site/why-photo.jpg'), 'label' => 'Snap Fun Studio'],
    ];
    while ($photoPool->count() < 8) {
        foreach ($fallbackPhotos as $fp) {
            $photoPool->push($fp);
            if ($photoPool->count() >= 8) break;
        }
    }
    $fanPhotos = $photoPool->take(5)->values();
    $bentoPhotos = $photoPool->take(5)->values();
    $marqueePhotos = $photoPool->take(4)->values();
    $featuredPackages = collect($packages ?? [])->take(3)->values();
@endphp

@section('preload')
    <link rel="stylesheet" href="{{ asset('css/site-home-modern.css') }}?v=4">
    <link rel="preload" as="image" href="{{ $fanPhotos[2]['url'] ?? asset('img/Pinpin-01.png') }}" fetchpriority="high">
@endsection

@section('content')
<div class="pr-page">

    {{-- 1. HERO: Editorial Dual-Tone + Fanned Photo Card Stack --}}
    <section class="pr-hero">
        <div class="pr-wrap">
            <span class="pr-kicker">
                <i class="fa-solid fa-camera-retro"></i>
                <span>{{ Site::get('hero_eyebrow') ?: 'Self Photo Studio & Photobooth Serang' }}</span>
            </span>

            <h1 class="pr-h1">
                Abadikan momen<br>
                <span class="muted">terbaik kamu.</span>
            </h1>

            <p class="pr-sub">{{ Site::get('hero_subtitle') }}</p>

            <div class="pr-actions">
                <a class="pr-btn pr-btn-dark" href="{{ Site::get('hero_btn1_url', '/booking') }}">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>{{ Site::get('hero_btn1_label') ?: 'Booking Sekarang' }}</span>
                </a>
                <a class="pr-btn pr-btn-white" target="_blank" rel="noopener" href="{{ Site::wa((string) Site::get('hero_btn2_wa_text')) }}">
                    <i class="fa-brands fa-whatsapp" style="color:#16a34a"></i>
                    <span>{{ Site::get('hero_btn2_label') ?: 'Tanya Admin' }}</span>
                </a>
            </div>

            <div class="pr-fan-stage" aria-label="Galeri foto pilihan Snap Fun Studio">
                <span class="pr-sticker s1">&#64;{{ ltrim((string) Site::get('instagram', 'snapfunstudio'), '@') }}</span>
                <span class="pr-sticker s2">Self Photo &bull; Booth</span>
                <span class="pr-sticker s3">Lt 1 &amp; Lt 2 Ready</span>

                @foreach($fanPhotos as $idx => $ph)
                    <div class="pr-fan-card c{{ $idx + 1 }}">
                        <img src="{{ $ph['url'] }}" alt="{{ $ph['label'] }}" loading="{{ $idx === 2 ? 'eager' : 'lazy' }}" decoding="async">
                    </div>
                @endforeach
            </div>

            @if(!empty(Site::get('hero_highlights')))
                <div class="pr-hero-meta">
                    @foreach(Site::get('hero_highlights') as $hl)
                        <div><strong>{{ $hl['title'] ?? '' }}</strong> &middot; {{ $hl['text'] ?? '' }}</div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 2. WIDE PROMO SHOWCASE BANNER --}}
    @if($promos->isNotEmpty())
        <section class="pr-section-tight pr-reveal">
            <div class="pr-wrap">
                <div class="pr-banner-box" id="prPromoSlider">
                    <div class="pr-banner-track" id="prPromoTrack">
                        @foreach($promos as $p)
                            @php
                                $bgUrl = $p->image ? Site::url($p->image) : asset('img/site/why-photo.jpg');
                                $hasText = !empty($p->title) || !empty($p->badge) || !empty($p->description);
                            @endphp
                            <div class="pr-banner-slide {{ $hasText ? '' : 'image-only' }}" style="background-image:url('{{ $bgUrl }}')">
                                <div class="pr-banner-copy">
                                    @if($p->badge)
                                        <span class="pr-kicker" style="background:#FFD600;color:#0F172A;border:0">{{ $p->badge }}</span>
                                    @endif
                                    @if($p->title)
                                        <h3>{{ $p->title }}</h3>
                                    @endif
                                    @if($p->description)
                                        <p style="font-size:.98rem;opacity:.92;margin:0 0 14px">{{ $p->description }}</p>
                                    @endif
                                    @if($p->link_url)
                                        <a class="pr-btn pr-btn-yellow" href="{{ $p->link_url }}" style="padding:10px 20px;font-size:.86rem">
                                            <span>{{ $p->link_label ?: 'Booking Promo' }}</span>
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($promos->count() > 1)
                        <div class="pr-banner-controls">
                            <button type="button" class="pr-circle-btn" aria-label="Sebelumnya" onclick="prPromoStep(-1)"><i class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" class="pr-circle-btn" aria-label="Berikutnya" onclick="prPromoStep(1)"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    @endif
                </div>
            </div>
        </section>
        @if($promos->count() > 1)
            <script>
                (function () {
                    var i = 0, total = {{ $promos->count() }};
                    var track = document.getElementById('prPromoTrack');
                    window.prPromoStep = function (d) {
                        i = (i + d + total) % total;
                        if (track) track.style.transform = 'translateX(-' + (i * 100) + '%)';
                    };
                    setInterval(function () { window.prPromoStep(1); }, 5000);
                })();
            </script>
        @endif
    @endif

    {{-- 3. EDITORIAL STATEMENT WITH INLINE THUMBNAILS --}}
    <section class="pr-section pr-reveal">
        <div class="pr-wrap">
            <div class="pr-statement">
                Baik untuk
                <span class="pr-inline-pill"><img src="{{ $fanPhotos[0]['url'] }}" alt=""></span>
                foto bareng bestie,
                <span class="muted">pas foto aesthetic,</span>
                maupun
                <span class="pr-inline-pill"><img src="{{ $fanPhotos[3]['url'] }}" alt=""></span>
                event photobooth —
                <span class="muted">semua terasa lebih seru di</span>
                Snap Fun Studio.
            </div>

            <div class="pr-logos">
                @foreach(Site::get('events') as $e)
                    <div class="pr-logo-pill">
                        @if(!empty($e['logo']))
                            <img src="{{ Site::url($e['logo']) }}" alt="{{ $e['name'] ?? '' }}" loading="lazy">
                        @endif
                        <span>{{ $e['name'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. BENTO GALLERY GRID WITH SPOTLIGHT CARD --}}
    <section class="pr-section-tight pr-reveal">
        <div class="pr-wrap">
            <div style="text-align:center">
                <span class="pr-kicker">Galeri &amp; Background</span>
                <h2 class="pr-h2">Setiap jepretan <span class="muted">punya cerita.</span></h2>
            </div>

            <div class="pr-bento-grid">
                <div class="pr-bento-tile spotlight">
                    <span class="pr-bento-tag">&#64;{{ ltrim((string) Site::get('instagram', 'snapfunstudio'), '@') }}</span>
                    <img src="{{ $bentoPhotos[0]['url'] }}" alt="{{ $bentoPhotos[0]['label'] }}" loading="lazy">
                    <div class="pr-spotlight-info">
                        <div style="font-size:1.35rem;font-weight:800;letter-spacing:-0.02em">Snap Fun Studio</div>
                        <div style="font-size:.9rem;opacity:.88;margin-top:4px">Hasil tajam, lighting studio pro, langsung kirim soft file!</div>
                    </div>
                </div>
                @for($k = 1; $k < 5; $k++)
                    <div class="pr-bento-tile">
                        <img src="{{ $bentoPhotos[$k]['url'] ?? $fanPhotos[$k % 5]['url'] }}" alt="{{ $bentoPhotos[$k]['label'] ?? 'Snap Fun' }}" loading="lazy">
                    </div>
                @endfor
            </div>
        </div>
    </section>

    {{-- 5. SPLIT FEATURE BENTO 2x2 (Produk & Custom Frame) --}}
    <section class="pr-section pr-reveal">
        <div class="pr-wrap">
            <span class="pr-kicker">{{ Site::get('home_products_eyebrow') ?: 'Layanan Kami' }}</span>
            <h2 class="pr-h2">{{ Site::get('home_products_title') ?: 'Pilih pengalaman' }} <span class="muted">favoritmu.</span></h2>

            <div class="pr-prod-grid">
                <a href="{{ route('site.studio') }}" class="pr-prod-card blue">
                    <div>
                        <span class="pr-kicker" style="background:rgba(255,255,255,0.18);color:#fff;border:0">{{ Site::get('studio_tag') ?: 'Studio' }}</span>
                        <h3>{{ Site::get('studio_card_title') }}</h3>
                        <p>{{ Site::get('studio_summary') }}</p>
                    </div>
                    <span style="font-weight:700;font-size:.9rem;display:inline-flex;align-items:center;gap:8px;margin-top:18px">
                        <span>{{ Site::get('studio_more_label') ?: 'Lihat Studio' }}</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </span>
                </a>

                <a href="{{ route('site.booth') }}" class="pr-prod-card white">
                    <div>
                        <span class="pr-kicker">{{ Site::get('booth_tag') ?: 'Event Booth' }}</span>
                        <h3>{{ Site::get('booth_card_title') }}</h3>
                        <p>{{ Site::get('booth_summary') }}</p>
                    </div>
                    <span style="font-weight:700;font-size:.9rem;color:#1759CA;display:inline-flex;align-items:center;gap:8px;margin-top:18px">
                        <span>{{ Site::get('booth_more_label') ?: 'Lihat Booth' }}</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </span>
                </a>

                <a href="{{ route('site.express') }}" class="pr-prod-card orange">
                    <div>
                        <span class="pr-kicker" style="background:#01013D;color:#FFD600;border:0">{{ Site::get('express_tag') ?: 'Express' }}</span>
                        <h3>{{ Site::get('express_card_title') }}</h3>
                        <p>{{ Site::get('express_summary') }}</p>
                    </div>
                    <span style="font-weight:700;font-size:.9rem;color:#01013D;display:inline-flex;align-items:center;gap:8px;margin-top:18px">
                        <span>{{ Site::get('express_more_label') ?: 'Lihat Express' }}</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </span>
                </a>

                <div class="pr-prod-card dark" style="cursor:pointer" onclick="openCustomFrameModal()">
                    <div>
                        <span class="pr-kicker" style="background:#FFD600;color:#0F172A;border:0">{{ Site::get('custom_frame_eyebrow') ?: 'Custom Frame' }}</span>
                        <h3>{{ Site::get('custom_frame_title') }}</h3>
                        <p>{{ Site::get('custom_frame_subtitle') }}</p>
                    </div>
                    <span style="font-weight:700;font-size:.9rem;color:#FFD600;display:inline-flex;align-items:center;gap:8px;margin-top:18px">
                        <span>{{ Site::get('custom_frame_btn_label') ?: 'Buat Custom Frame' }}</span>
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. TILTED LAYERED PRICING / PAKET CARDS --}}
    @if($featuredPackages->isNotEmpty())
        <section class="pr-section pr-reveal">
            <div class="pr-wrap" style="text-align:center">
                <span class="pr-kicker">Paket Populer</span>
                <h2 class="pr-h2">Harga transparan <span class="muted">tanpa ribet.</span></h2>

                <div class="pr-pricing-wrap">
                    @foreach($featuredPackages as $idx => $pkg)
                        <div class="pr-price-card">
                            @if($idx === 1)
                                <span class="pr-pop-badge">Populer</span>
                            @endif
                            <div>
                                <div style="font-weight:800;font-size:1.05rem">{{ $pkg->title }}</div>
                                <div class="pr-price-amount">Rp{{ number_format((int) $pkg->price, 0, ',', '.') }}</div>
                                <div style="font-size:.88rem;line-height:1.6;opacity:.9;white-space:pre-line">{{ trim((string) $pkg->description) }}</div>
                            </div>
                            <a href="{{ url('/booking') }}" class="pr-btn {{ $idx === 1 ? 'pr-btn-yellow' : 'pr-btn-blue' }}" style="justify-content:center;margin-top:24px;width:100%">
                                Booking Paket
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. BRIGHT MARQUEE RIBBON WITH INLINE THUMBNAILS --}}
    <div class="pr-wrap pr-reveal">
        <div class="pr-marquee-shell" aria-hidden="true">
            <div class="pr-marquee-track">
                @for($rep = 0; $rep < 2; $rep++)
                    @foreach(['Self Photo Studio', 'Photobooth Event', 'Custom Frame', 'Cetak Instan', 'Soft File Drive'] as $mi => $mtext)
                        <span class="pr-marquee-item">
                            <img class="pr-marquee-thumb" src="{{ $marqueePhotos[$mi % $marqueePhotos->count()]['url'] }}" alt="">
                            <span>{{ $mtext }}</span>
                        </span>
                    @endforeach
                @endfor
            </div>
        </div>
    </div>

    {{-- 8. LOKASI & SIRKEL --}}
    <section class="pr-section pr-reveal">
        <div class="pr-wrap">
            <div class="pr-prod-grid" style="align-items:stretch;margin-top:0">
                <div class="pr-prod-card white" style="justify-content:center">
                    <span class="pr-kicker">{{ Site::get('home_sirkel_eyebrow') ?: 'Komunitas' }}</span>
                    <h2 class="pr-h2" style="font-size:2rem">{{ Site::get('home_sirkel_title') }}</h2>
                    <p style="margin:14px 0 22px;color:#64748B">{{ Site::get('sirkel_intro') }}</p>
                    <div>
                        <a class="pr-btn pr-btn-yellow" href="{{ route('site.sirkel') }}">
                            <i class="fa-solid fa-users"></i>
                            <span>{{ Site::get('home_sirkel_btn_label') ?: 'Gabung Sirkel' }}</span>
                        </a>
                    </div>
                </div>

                <div class="pr-prod-card blue">
                    <div>
                        <h3 style="margin-top:0">{{ Site::get('home_visit_title') ?: 'Kunjungi Studio Kami' }}</h3>
                        <p><i class="fa-solid fa-location-dot" style="color:#FFD600"></i> <strong>{{ Site::get('address') }}</strong></p>
                        @if(Site::get('operational_hours'))
                            <p style="margin-top:6px"><i class="fa-regular fa-clock" style="color:#FFD600"></i> {{ Site::get('operational_hours') }}</p>
                        @endif
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:22px">
                        @if(Site::get('maps_url'))
                            <a class="pr-btn pr-btn-yellow" target="_blank" rel="noopener" href="{{ Site::get('maps_url') }}" style="padding:10px 18px;font-size:.86rem">
                                <i class="fa-solid fa-map-location-dot"></i>
                                <span>{{ Site::get('home_visit_maps_label') ?: 'Google Maps' }}</span>
                            </a>
                        @endif
                        <a class="pr-btn pr-btn-white" href="{{ route('site.contact') }}" style="padding:10px 18px;font-size:.86rem">
                            <i class="fa-solid fa-headset"></i>
                            <span>{{ Site::get('home_visit_contact_label') ?: 'Kontak' }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>

<script>
    (function () {
        var els = document.querySelectorAll('.pr-reveal');
        if (!('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.01, rootMargin: '0px 0px 80px 0px' });
        els.forEach(function (el) { io.observe(el); });
        // Jaga agar section tidak pernah macet transparan saat scroll cepat
        setTimeout(function () {
            els.forEach(function (el) { el.classList.add('in'); });
        }, 900);
    })();
</script>
@endsection
