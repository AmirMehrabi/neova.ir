<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#faf6ec">
    <title>نئووا | سینما به روایت ما</title>
    @if($screen === "/")
        <meta name="description" content="در نئووا نقد فیلم بخوان، فیلم‌های دیده‌شده را ثبت کن و از صحنه‌هایی بنویس که در خاطرت مانده‌اند.">
    @endif
    <link rel="icon" href="/logo/Neova-PNG/01-Spectator/brand/symbol-512.png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.cinema = {{ Js::from($state + ['authError' => $errors->any() ? (old('name') ? 'register' : 'join') : null]) }};</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="cinemalog">
@include('icons')
<header class="relative z-10 site-surface">
    <div class="wrap flex h-17 items-center gap-2 sm:gap-4 md:h-19 lg:gap-12" @click.outside="menu=false">
        <button class="md:hidden" aria-label="منو" @click="menu=!menu" :aria-expanded="menu"><svg><use href="#menu"/></svg></button>
        <a href="/" class="shrink-0"><img src="/logo/Neova-PNG/01-Spectator/brand/horizontal-fa-512.png" alt="نئووا" class="w-24 sm:w-32"></a>
        <nav :class="menu ? 'flex' : 'hidden'" class="absolute inset-x-0 top-full flex-col gap-6 site-surface p-6 font-medium text-copy md:static md:flex md:flex-row md:p-0 lg:gap-9" @click="menu=false">
            <a @class(['text-clay' => $screen === '/']) href="/">خانه</a>
            <a href="/#movies" @class(['text-clay' => $film !== null])>فیلم‌ها</a>
            <a href="/#lists">لیست‌ها</a>
            <a href="/#reviews">روایت‌ها</a>
        </nav>
        <div class="ms-auto flex items-center gap-2 sm:gap-4 lg:gap-7">
            <button @click="open('search')" aria-label="جستجو" class="flex items-center gap-3 text-sm text-muted md:rounded-full md:bg-ink/5 md:px-4 md:py-2.5 lg:w-58">
                <svg><use href="#search"/></svg><span class="hidden lg:block">جستجوی فیلم‌ها...</span>
            </button>
            <button @click="name ? location.assign('/library') : open('join')" class="flex items-center gap-2 text-sm font-bold sm:text-base">
                <svg><use href="#user"/></svg><span class="max-w-25 truncate" x-text="name || 'ورود / عضویت'">ورود / عضویت</span>
            </button>
        </div>
    </div>
</header>
<main>
@if($author)
    <section class="wrap py-12">
        <div class="sheet mb-8 flex items-center justify-between gap-4">
            <h1 class="text-2xl font-black wrap-anywhere">{{ $author->name }}</h1>
            @auth
                @if(auth()->id()!==$author->id)
                    <form method="post" action="/follow/{{ $author->id }}">@csrf
                        <button class="action" name="follow" value="{{ $following->contains($author->id)?0:1 }}">{{ $following->contains($author->id)?'لغو دنبال کردن':'+ دنبال کردن' }}</button>
                    </form>
                @endif
            @else
                <button class="action" @click="open('join')">دنبال کردن</button>
            @endauth
        </div>
        <h2 class="mb-6">نقدهای عمومی</h2>
        <p x-show="!community.length">هنوز نقدی منتشر نشده.</p>
        <template x-for="item in community">
            <a class="mb-6 flex items-start gap-5 border-b border-ink/15 pb-6" :href="'/films/'+item.id">
                <img class="poster max-w-24" :src="byId(item.id).poster" :alt="byId(item.id).title">
                <div><b x-text="byId(item.id).title"></b> <span class="text-clay" x-text="item.rating?'★ '+item.rating:''"></span><p class="mt-3 leading-8 wrap-anywhere text-copy" x-text="item.body"></p></div>
            </a>
        </template>
    </section>
@elseif($film !== null)
    @include('film')
@elseif($screen==='library' || $screen==='staff')
    @include('library')
@else
    <div class="wrap pb-14">
        <section class="grid items-center gap-8 border-b py-10 md:grid-cols-2 md:gap-0 md:py-16">
            <div>
                <h1 class="text-[11vw] leading-relaxed font-black tracking-tight md:text-[min(5.2vw,72px)]">سینما به روایت <span class="relative text-clay">ما<svg class="absolute -right-[6%] bottom-[4%] h-auto w-[112%]" viewBox="0 0 100 14" aria-hidden="true"><path d="M3 11Q46 -1 97 6Q60 5 25 12" stroke-width="3"/></svg></span></h1>
                <p class="mt-2 mb-6 max-w-md leading-8 text-[#524e46] md:text-lg md:leading-9">بعضی صحنه‌ها بعد از فیلم با ما تا خانه می‌آیند. اینجا از آن‌ها می‌نویسیم. تو کدام صحنه را هنوز به یاد داری؟</p>
                <div class="flex flex-wrap items-center gap-5 text-sm font-bold sm:text-base">
                    @if(count($state['editorial']) || count($state['community']))
                        <button class="journal-button" @click="readReview()">تازه‌ترین نقد ←</button>
                    @else
                        <a class="journal-button" href="#movies">دیدن فیلم‌ها ←</a>
                    @endif
                    <button class="border-b text-clay" @click="open('write')">تو هم بنویس ✎</button>
                </div>
            </div>
            <div class="poster-fan relative row-start-1 h-[min(54vw,250px)] md:col-start-2 md:h-[min(26vw,360px)]" aria-hidden="true">
                <img src="/images/8.jpg" alt="" class="-translate-x-[104%] -rotate-14">
                <img src="/images/0.jpg" alt="" class="translate-x-[4%] rotate-14">
                <img src="/images/3.jpg" alt="" class="-translate-x-1/2 -rotate-3">
            </div>
        </section>

        <section id="movies" class="py-8">
            <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <h2>دفتر فیلم‌ها</h2>
                <div class="flex gap-3 text-sm">
                    <input type="search" x-model="archiveQuery" placeholder="جست‌وجوی فیلم یا کارگردان…" aria-label="جست‌وجوی فیلم یا کارگردان" class="min-w-0 md:w-60">
                    <select x-model="order" class="shrink-0" aria-label="ترتیب فیلم‌ها">
                        <option value="recent">نقدهای تازه</option>
                        <option value="rating">بالاترین امتیاز</option>
                        <option value="year">سال ساخت</option>
                    </select>
                </div>
            </div>
            <p x-cloak x-show="!archive.length">فیلمی پیدا نشد.</p>
            <div class="grid grid-cols-2 gap-x-4 gap-y-7 sm:grid-cols-4 lg:grid-cols-6 lg:gap-x-5">
                <template x-for="item in archive" :key="item.id">
                    <a class="cover-link" :href="'/films/'+item.id">
                        <img class="poster mb-3" :src="item.poster" alt="">
                        <strong class="block" x-text="item.title"></strong>
                        <small class="text-[#71695d]" x-text="item.year.toLocaleString('fa-IR',{useGrouping:false})"></small>
                        <span class="float-left font-bold text-clay" x-show="score(item)" x-text="'★ '+score(item).toLocaleString('fa-IR',{maximumFractionDigits:1})" :title="editorial.some(r=>r.id===item.id && r.rating)?'امتیاز نئووا از ۵':'میانگین کاربران از ۵'"></span>
                    </a>
                </template>
            </div>
        </section>

        @if(count($state['editorial']))
            <section class="border-t py-8">
                <div class="mb-5 flex items-center justify-between">
                    <h2>نقدهای نئووا</h2>
                    <button class="text-clay" @click="readReview(true)">نقد تصادفی ↗</button>
                </div>
                <div class="grid gap-6 md:grid-cols-3">
                    <template x-for="review in editorial.slice(0,3)">
                        <a class="border-s-2 border-clay ps-4" :href="'/films/'+review.id+'#review-'+review.user_id">
                            <strong x-text="byId(review.id).title"></strong>
                            <p class="mt-2 line-clamp-4 leading-8 wrap-anywhere" x-text="review.body"></p>
                        </a>
                    </template>
                </div>
            </section>
        @endif
        <div class="grid gap-12 border-t pt-8 md:grid-cols-[1.7fr_1fr]">
            <section id="reviews">
                <div class="heading"><h2><svg><use href="#comment"/></svg>روایت‌های شما</h2>@auth<button @click="friends=!friends" x-text="friends?'همه':'دنبال‌شده‌ها'"></button>@endauth</div>
                <button x-cloak x-show="!friends&&!community.length" class="text-clay" @click="open('write')">اولین روایت را تو بنویس ←</button>
                <p x-show="friends&&!feed.length" class="text-muted">از صفحه‌ی نقدها روی نام نویسنده بزن و او را دنبال کن.</p>
                <template x-for="review in (friends?feed:community.slice(0,6))">
                    <article class="mb-5 flex gap-5 border-b border-black/15 pb-5">
                        <button class="w-22 shrink-0 self-start" @click="location.assign('/films/'+review.id+'#review-'+review.user_id)"><img class="poster" :src="byId(review.id).poster" :alt="byId(review.id).title"></button>
                        <div>
                            <button class="text-lg font-bold" @click="location.assign('/films/'+review.id+'#review-'+review.user_id)" x-text="byId(review.id).title"></button>
                            <div class="my-1 flex gap-3 text-sm text-muted"><a :href="review.user_id?'/members/'+review.user_id:null" x-text="review.user"></a><span class="text-clay" x-text="'★'.repeat(Math.floor(review.rating))"></span></div>
                            <p class="line-clamp-4 leading-8 wrap-anywhere text-copy" x-text="review.body"></p>
                        </div>
                    </article>
                </template>
            </section>
            <section id="lists">
                <div class="heading"><h2><svg><use href="#list"/></svg>لیست‌های پیشنهادی</h2></div>
                <template x-for="list in lists">
                    <button class="mb-6 block w-full text-start font-bold" @click="collection=list;open('list')">
                        <span class="mb-3 flex -space-x-2">
                            <template x-for="id in list.ids"><img class="poster max-w-[26%] ring-2 ring-[#faf6ec]" :src="byId(id).poster" :alt="byId(id).title"></template>
                        </span>
                        <span x-text="list.title"></span>
                    </button>
                </template>
            </section>
        </div>
    </div>
@endif
</main>
<div x-cloak x-show="notice" x-transition role="status" class="fixed bottom-6 left-1/2 z-20 -translate-x-1/2 rounded-xl bg-white px-6 py-3 text-center text-sm font-bold text-black shadow-xl" x-text="notice"></div>
<footer class="border-t border-ink/15 py-7 text-center text-sm text-muted"><img class="mx-auto mb-2 w-24" src="/logo/Neova-PNG/01-Spectator/brand/horizontal-en-512.png" alt="Neova">سینما به روایت ما</footer>
@include('dialog')
</body>
</html>
