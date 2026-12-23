@php
$stories = [
['علمی‌تخیلی · ماجراجویی',166,'پل آتریدیس در میان فرمن‌ها پناه گرفته است. در دل بیابان‌های آراکیس باید بین عشق به چانی و سرنوشتی که دیگران برایش نوشته‌اند انتخاب کند.'],
['انیمیشن · ماجراجویی',102,'رباتی در جزیره‌ای دورافتاده از خواب بیدار می‌شود و برای مراقبت از یک جوجه‌غاز، باید زبان طبیعت را یاد بگیرد.'],
['زندگی‌نامه · تاریخی',180,'رابرت اوپنهایمر در سال‌های جنگ جهانی دوم در مرکز پروژه‌ای قرار می‌گیرد که زندگی او و تاریخ جهان را برای همیشه تغییر می‌دهد.'],
['درام · عاشقانه',106,'نورا و هه‌سونگ، دو دوست دوران کودکی در سئول، پس از سال‌ها در نیویورک دوباره به هم می‌رسند. یک هفته فرصت دارند تا به زندگی‌هایی فکر کنند که هرگز نزیسته‌اند.'],
['وحشت · علمی‌تخیلی',141,'ستاره‌ای که برنامه‌ی تلویزیونی‌اش را از دست داده، با پیشنهاد عجیبی روبه‌رو می‌شود؛ فرصتی برای ملاقات با نسخه‌ی جوان‌تر خودش.'],
['علمی‌تخیلی · درام',169,'زمین دیگر مثل گذشته جای زندگی نیست. کوپر از فرزندانش خداحافظی می‌کند تا در آن سوی یک کرم‌چاله، خانه‌ی تازه‌ای برای انسان پیدا کند.'],
['درام · خانوادگی',123,'سیمین می‌خواهد از ایران برود و نادر نمی‌تواند پدر بیمارش را تنها بگذارد. ورود پرستاری تازه به خانه، تصمیم آن‌ها را پیچیده‌تر می‌کند.'],
['درام · دلهره‌آور',132,'پسر خانواده‌ی کیم تدریس خصوصی در خانه‌ای مجلل را شروع می‌کند. خیلی زود برای هر یک از اعضای خانواده‌اش هم نقشی در این خانه پیدا می‌شود.'],
['کمدی · ماجراجویی',99,'سرگذشت سرپیشخدمت هتلی افسانه‌ای و پادوی جوانش، از یک تابلوی گمشده تا ماجرای ارثیه‌ای بزرگ.'],
['موزیکال · عاشقانه',128,'در لس‌آنجلس، یک بازیگر تازه‌کار و یک نوازنده‌ی جاز عاشق هم می‌شوند. هر دو در تعقیب رویایی هستند که شاید مسیرشان را از هم جدا کند.'],
['درام · موسیقی',106,'یک نوازنده‌ی جوان درامز به گروه جاز استاد سخت‌گیری راه پیدا می‌کند. مرز میان تمرین برای رسیدن به کمال و از دست دادن خود کجاست؟'],
['علمی‌تخیلی · معمایی',164,'مأمور کی در لس‌آنجلس آینده به رازی قدیمی برمی‌خورد که او را به جست‌وجوی ریک دکارد، مأموری که سال‌ها پیش ناپدید شده، می‌کشاند.']
];
[$genre,$minutes,$story]=$stories[$film];
@endphp
<div class="wrap relative isolate pb-16">
    <div class="movie-art h-115"><img src="/images/{{ $film }}.jpg" alt=""></div>
    <div class="flex items-start gap-5 py-9 md:gap-10 md:py-14">
        <img class="poster max-w-[32%] shadow-2xl md:max-w-57" src="/images/{{ $film }}.jpg" :alt="film.title">
        <div class="min-w-0 flex-1 self-center">
            <p class="eyebrow" x-text="film.year.toLocaleString('fa-IR',{useGrouping:false})+'  /  '+({{$minutes}}).toLocaleString('fa-IR')+' دقیقه'"></p>
            <h1 class="my-2 text-2xl leading-normal font-black md:text-5xl" x-text="film.title"></h1>
            <p class="text-gray-300 md:text-xl" x-text="film.english"></p>
            <p class="mt-4 text-sm text-gray-300">کارگردان <b class="mr-1 text-white" x-text="film.director"></b></p>
            <p class="mt-2 text-sm text-gray-300">{{ $genre }}</p>
            <p class="mt-6 hidden max-w-xl text-lg leading-9 text-gray-200 md:block">{{ $story }}</p>
        </div>
    </div>
    <p class="mb-6 leading-8 text-gray-200 md:hidden">{{ $story }}</p>
    <div class="grid items-start gap-8 md:grid-cols-[320px_1fr]">
        <aside class="sheet space-y-5">
            <div class="flex items-center justify-between"><h2>فعالیت من</h2><a href="/library" class="eyebrow">دفتر من ←</a></div>
            <div class="grid grid-cols-2 gap-2">
                <button class="action" :aria-pressed="!!entry.watched" @click="update('watched',entry.watched?null:today)"><svg><use href="#eye"/></svg>دیده‌ام</button>
                <button class="action" :aria-pressed="!!entry.favorite" @click="update('favorite',!entry.favorite)"><svg><use href="#heart"/></svg>محبوب من</button>
                <button class="action col-span-2" :aria-pressed="!!entry.saved" @click="update('saved',!entry.saved)" x-text="entry.saved?'✓ در لیست تماشا':'+ افزودن به لیست تماشا'"></button>
            </div>
            <div x-show="entry.watched">
                <label class="text-sm text-gray-300">تاریخ تماشا · <span x-text="entry.watched && date(entry.watched)"></span>
                    <input type="date" class="mt-2 scheme-dark" :value="entry.watched" :max="today" @change="if($event.target.value)update('watched',$event.target.value)">
                </label>
            </div>
            <div class="border-t border-white/10 pt-5">
                <div class="flex justify-between text-sm">امتیاز من <button x-show="entry.rating" @click="update('rating',null)" class="text-gray-400">پاک کردن</button></div>
                <div class="mt-2 flex justify-center" dir="ltr" x-data="{hover:0}" @mouseleave="hover=0">
                    <template x-for="n in 10"><button class="relative h-12 w-6 overflow-hidden" :aria-label="n/2+' ستاره'" @mouseenter="hover=n/2" @click="update('rating',n/2)">
                        <span class="absolute top-0 w-12 text-center text-[42px] leading-12" :class="[(hover||entry.rating)>=n/2?'text-gold':'text-gray-600',n%2?'left-0':'right-0']">★</span>
                    </button></template>
                </div>
                <p class="text-center text-sm text-gray-400" x-text="statsForFilm?.votes?'میانگین کاربران '+Number(statsForFilm.score).toLocaleString('fa-IR',{maximumFractionDigits:1})+' از ۵':'هنوز امتیازی ثبت نشده'"></p>
            </div>
        </aside>
        <section class="min-w-0">
            <div class="heading"><h2><svg><use href="#comment"/></svg>نقد و نظر</h2></div>
            <template x-for="item in editorial" :key="item.user_id">
                <article class="sheet mb-6" :id="'review-'+item.user_id">
                    <h2 class="mb-2 text-gold">نقد سینمالاگ</h2>
                    <a :href="'/members/'+item.user_id" x-text="item.user"></a>
                    <span class="mr-3 text-gold" x-text="item.rating?'★ '+item.rating:''"></span>
                    <p class="mt-3 leading-8 wrap-anywhere whitespace-pre-line" x-text="item.body"></p>
                </article>
            </template>
            <form id="write" class="sheet mb-6" @submit.prevent="update('review',text.trim())">
                <textarea x-ref="review" class="w-full resize-y leading-8 outline-none" rows="3" x-model="text" maxlength="3000" placeholder="این فیلم چه حسی بهت داد؟" required></textarea>
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-4">
                    <span class="text-xs text-gray-400">نقد عمومی · با ثبت نقد، فیلم به دیده‌ها اضافه می‌شود.</span>
                    <button type="button" class="text-sm text-rose-300" x-show="entry.review" @click="if(confirm('نقد حذف شود؟'))update('review',null)">حذف</button>
                    <button class="primary disabled:opacity-50" :disabled="busy" x-text="entry.review?'ویرایش نقد':'انتشار نقد'"></button>
                </div>
            </form>
            <p x-show="!community.length" class="text-sm text-gray-400">تو از این فیلم چه چیزی به یاد داری؟</p>
            <template x-for="item in community">
                <article :id="'review-'+item.user_id" class="border-b border-white/10 py-5"><a class="font-bold" :href="'/members/'+item.user_id" x-text="item.user"></a> <span class="mr-3 text-gold" x-text="item.rating?'★ '+item.rating:''"></span><p class="mt-3 leading-8 wrap-anywhere whitespace-pre-line text-gray-300" x-text="item.body"></p></article>
            </template>
            <h2 class="mt-10 mb-5">پیشنهاد بعدی</h2>
            <div class="grid grid-cols-4 gap-3"><template x-for="item in related"><a class="cover-link" :href="'/films/'+item.id"><img class="poster" :src="item.poster" :alt="item.title"></a></template></div>
        </section>
    </div>
</div>
