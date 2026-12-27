<x-layout title="انتشار موسیقی">
@php
$reviewing=$session?->state==='pending' && auth()->user()->can('admin');
$config=[
    'id'=>$session?->id,'state'=>$session?->state??'draft','review'=>$reviewing,'editable'=>$editable,
    'format'=>request()->is('upload')?'single':'album',
    'payload'=>json_decode($session?->payload??'null',true),'files'=>$files,
    'artists'=>$artists,'managed'=>$managed,'genres'=>$genres,
    'album'=>$album?['existing'=>$album->id,'title'=>$album->title,'artist_id'=>$album->album->artist_id,'date'=>$album->getRawOriginal('released_at'),'description'=>$album->description,'format'=>$album->album->format,'label'=>$album->album->label]:null
];
@endphp
<div class="mx-auto max-w-4xl space-y-5" x-data="releaseStudio(@js($config))">
<header class="flex flex-wrap items-center justify-between gap-3">
<h1>{{ $reviewing?'بررسی مشارکت':'انتشار موسیقی' }}</h1>
<nav class="flex flex-wrap gap-2"><a class="btn" href="/studio/submissions">آثار و مشارکت‌های من</a>@can('admin')<a class="btn" href="/admin/submissions">بررسی مشارکت‌ها</a>@endcan</nav>
</header>
@if($session)
<p class="text-muted">{{ $owner->name }} · {{ '@'.$owner->username }} · {{ $reviewing?'مشارکت‌های منتشرشده '.($history['published']??0).' · رد شده '.($history['rejected']??0):'' }}</p>
@foreach($reviews as $item)<p class="notice">{{ ['approve'=>'تأیید','reject'=>'رد','changes'=>'درخواست اصلاح','duplicate'=>'تکراری'][$item->decision] }} · {{ $item->reason }} · {{ $item->created_at }}</p>@endforeach
@endif
<p class="notice" x-show="state==='pending' && !reviewing">منتظر بررسی مدیر <button class="btn" @click="save('withdraw')">بازگشت به پیش‌نویس</button></p>
<p class="notice" x-show="state==='failed'">انتشار کامل نشد. فایل ناموفق را جایگزین کنید یا دوباره برای انتشار اقدام کنید.</p>
<p class="notice" x-show="state==='processing'" aria-live="polite">در حال پردازش <span x-text="fa(rows.filter(r=>r.status==='پردازش شد').length)+' از '+fa(rows.length)"></span> · می‌توانید این صفحه را ببندید.</p>
<form class="space-y-5" @submit.prevent @input="schedule()" @change="schedule()">
<fieldset :disabled="busy || !editable" class="box min-w-0 space-y-5">
<div class="flex flex-wrap gap-2" x-show="!reviewing && !details.existing">
@foreach(['single'=>'تک‌آهنگ','album'=>'آلبوم','ep'=>'EP','compilation'=>'مجموعه'] as $key=>$name)
<button type="button" class="btn" :class="details.format==='{{ $key }}' && 'bg-white text-black'" :aria-pressed="details.format==='{{ $key }}'" @click="details.format='{{ $key }}';schedule()" @if($key==='single') :disabled="rows.length>1" @endif>{{ $name }}</button>
@endforeach
</div>
<label x-show="!reviewing && !details.existing"><input type="checkbox" x-model="details.contribution" @change="details.artist_id='';dirty.artist_id=false;$nextTick(()=>suggest())"> مشارکت در آرشیو هنرمند دیگر · با تأیید مدیر</label>
<label x-show="editable && !reviewing" class="cursor-pointer rounded-xl border-2 border-dashed border-accent/50 bg-accent/5 p-5 text-center hover:bg-accent/10" @dragover.prevent @drop.prevent="add($event.dataTransfer.files)">
<x-icon name="upload" class="mx-auto mb-2 size-8 text-accent"/>
<strong>فایل‌های موسیقی را اینجا رها یا انتخاب کنید</strong>
<small class="mt-1 block text-muted">حداکثر ۳۰ آهنگ · هر فایل {{ config('neova.audio_mb') }} مگابایت · MP3 WAV FLAC M4A OGG</small>
<input type="file" class="mx-auto max-w-sm" accept=".wav,.mp3,.ogg,.flac,.m4a" multiple @change="add($el.files);$el.value=''">
</label>
<div class="grid gap-4 sm:grid-cols-2" @input="if($event.target.name)dirty[$event.target.name]=true">
<label x-show="!details.contribution">نمایه انتشار<select name="artist_id" x-model="details.artist_id" :disabled="!!details.existing"><option value="">نمایه شخصی من</option>
@foreach($artists->whereIn('id',$managed) as $artist)<option value="{{ $artist->id }}">{{ $artist->name }}</option>@endforeach</select></label>
<template x-if="details.contribution"><div class="space-y-3">
<label>جستجوی هنرمند<input type="search" placeholder="نام یا شناسه" @input="artistQuery=$el.value.toLowerCase()"></label>
<label>انتشار برای<select x-model="details.artist_id" name="artist_id"><option value="">پیشنهاد هنرمند جدید</option>
@foreach($artists as $artist)<option x-show="!artistQuery || $el.textContent.toLowerCase().includes(artistQuery) || $el.selected" value="{{ $artist->id }}">{{ $artist->name }} · {{ $artist->slug }}</option>@endforeach</select></label>
<a class="btn" target="_blank" rel="noopener" x-show="artistUrl" :href="artistUrl">مشاهده آثار هنرمند ↗</a>
<label x-show="!details.artist_id">نام هنرمند پیشنهادی<input name="suggestion" maxlength="100" x-model="details.suggestion"></label>
</div></template>
<label x-show="details.contribution">منبع اثر و اطلاعات مجوز انتشار<textarea x-model="details.source" :readonly="reviewing" maxlength="1500"></textarea></label>
<label>سبک همه آهنگ‌ها<select x-model="defaultGenre" @change="apply('genre_id',$el.value)"><option value="">انتخاب جداگانه</option>@foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
</div>
<div class="grid gap-4 sm:grid-cols-2" x-show="details.format!=='single'" @input="if($event.target.name)dirty[$event.target.name]=true">
<label>نام آلبوم<input name="title" maxlength="150" x-model="details.title"></label>
<label>تاریخ انتشار<input name="date" type="date" x-model="details.date"></label>
<label>ناشر<input maxlength="150" x-model="details.label"></label>
<label>توضیحات آلبوم<textarea maxlength="4000" x-model="details.description"></textarea></label>
<div class="space-y-2"><img x-show="cover" :src="cover||null" alt="" class="size-28 rounded-lg object-cover">
<label>کاور آلبوم<input type="file" accept="image/*" @change="dirty.coverId=true;artwork(details,$el.files[0]);$el.value=''"></label>
<button type="button" class="btn" x-show="cover" @click="dirty.coverId=true;details.coverId=null;schedule()">حذف کاور</button></div>
<div class="flex flex-wrap items-end gap-2">
<button type="button" class="btn" @click="apply('album',details.title)">اعمال نام آلبوم برای همه</button>
<button type="button" class="btn" :disabled="!cover" @click="apply('coverId',details.coverId)">کاور یکسان برای همه</button>
</div>
</div>
</fieldset>
<section class="box space-y-3" x-show="rows.length">
<div class="flex flex-wrap justify-between gap-3"><strong x-text="fa(rows.length)+' آهنگ · '+time(rows.reduce((n,r)=>n+(r.seconds||0),0))"></strong>
<span x-text="fa(rows.filter(r=>r.id).length)+' آماده · '+fa(rows.filter(r=>r.stage==='failed').length)+' ناموفق'"></span></div>
<progress class="w-full accent-accent" max="100" :value="percent"></progress>
<div class="flex flex-wrap justify-between gap-3 text-sm text-muted">
<span dir="ltr" x-text="percent+'% · '+mb(sent)+' / '+mb(total)+' MB'"></span>
<span x-show="active && speed && total>sent" x-text="mb(speed)+' MB/s · حدود '+time(Math.ceil((total-sent)/(speed||1)))+' باقی‌مانده'"></span>
<button type="button" class="btn" x-show="active" @click="rows.filter(r=>!r.id).forEach(r=>cancel(r))">لغو همه</button>
<button type="button" class="btn" x-show="editable && rows.length>1" @click="sortTracks();schedule()">مرتب‌سازی با دیسک و شماره</button>
</div>
</section>
<template x-for="(row,i) in rows" :key="row.key">
<article class="box min-w-0 space-y-4" @dragover.prevent @drop.prevent="move(dragging,i);dragging=null">
<x-upload-preview>
<span class="rounded bg-accent px-2 py-1 font-bold text-black" x-text="fa(i+1)"></span>
<span aria-live="polite" :class="row.stage==='failed'?'text-orange-300':'text-white'" x-text="row.status"></span>
</x-upload-preview>
<progress x-show="row.stage==='sending'" class="w-full accent-accent" :max="row.file.size" :value="row.sent"></progress>
<p x-show="details.format!=='single' && row.album && details.title && row.album!==details.title" class="text-sm text-orange-300">نام آلبوم این فایل متفاوت است.</p>
<fieldset class="min-w-0 space-y-3" :disabled="busy||!editable" @input="if($event.target.name)row.dirty[$event.target.name]=true">
<div class="flex flex-wrap items-end gap-2">
<label class="min-w-36 flex-1">نام آهنگ<input name="title" maxlength="150" x-model="row.title"></label>
<label class="w-20">شماره<input name="number" type="number" min="1" max="999" x-model.number="row.number"></label>
<label class="w-20">دیسک<input name="disc" type="number" min="1" max="999" x-model.number="row.disc"></label>
</div>
<div class="flex flex-wrap items-center gap-2" x-show="editable">
<button type="button" draggable="true" @dragstart="dragging=i;$event.dataTransfer.setData('text/plain',i)" @dragend="dragging=null" class="btn cursor-grab" x-show="rows.length>1" aria-label="جابجایی">☰</button>
<button type="button" class="btn" x-show="i>0" @click="move(i,i-1)">↑ بالا</button>
<button type="button" class="btn" x-show="i+1<rows.length" @click="move(i,i+1)">↓ پایین</button>
<button type="button" class="btn" x-show="!reviewing && !row.id && row.stage!=='failed'" @click="cancel(row)">لغو</button>
<button type="button" class="btn" x-show="row.stage==='failed'" @click="row.stage='waiting';pump()">تلاش دوباره</button>
<label class="btn" x-show="!reviewing">جایگزینی فایل<input type="file" class="sr-only" accept=".wav,.mp3,.ogg,.flac,.m4a" @change="add($el.files,i);$el.value=''"></label>
<button type="button" class="btn" x-show="!reviewing" @click="remove(i)">حذف</button>
</div>
<label>سبک در نوا<select name="genre_id" x-model="row.genre_id"><option value="">انتخاب سبک</option>@foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
<details :open="rows.length===1">
<summary class="py-2 text-orange-300">ویرایش اطلاعات فایل و کاور</summary>
<div class="grid gap-3 sm:grid-cols-2">
@foreach(\App\Models\Track::FILE_FIELDS+['tags'=>'برچسب‌ها با ویرگول'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" dir="auto" maxlength="{{ $field==='tags'?500:255 }}" x-model="row.{{ $field }}"></label>
@endforeach
<label>توضیحات<textarea name="description" x-model="row.description" maxlength="5000"></textarea></label>
<label>کاور<input type="file" accept="image/*" @change="row.dirty.coverId=true;artwork(row,$el.files[0]);$el.value=''"></label>
<div class="flex flex-wrap items-end gap-2">
<button type="button" class="btn" x-show="row.cover" @click="row.dirty.coverId=true;setCover(row,null);schedule()">حذف کاور</button>
<button type="button" class="btn" x-show="rows.length>1" @click="apply('artist',row.artist)">هنرمند یکسان برای همه</button>
</div>
</div>
<div class="mt-4 space-y-3">
<template x-for="(entry,j) in row.credits"><div class="flex flex-wrap gap-2">
<label class="min-w-36 flex-1">همکار<select x-model="entry.artist"><option value="">انتخاب هنرمند</option>@foreach($artists as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>
<label>نقش<select x-model="entry.credit"><option value="featured">خواننده مهمان</option><option value="producer">تهیه‌کننده</option><option value="composer">آهنگساز</option><option value="lyrics">ترانه‌سرا</option></select></label>
<button type="button" class="btn" @click="row.credits.splice(j,1);schedule()">حذف</button>
</div></template>
<button type="button" class="btn" @click="row.credits.push({artist:'',credit:'featured'})">+ افزودن همکار</button>
</div>
<p class="mt-3 text-sm text-muted">این اطلاعات در نوا ذخیره می‌شود. نمایهٔ انتشار را در بالای صفحه انتخاب کنید.</p>
</details>
</fieldset>
@if($reviewing)
<details><summary>اطلاعات اولیه فایل</summary><p class="break-words" x-text="Object.values(row.info||{}).filter(Boolean).join(' · ')"></p></details>
@endif
</article>
</template>
<section class="box space-y-4" x-show="editable">
@if($reviewing)
<label>پیام برای مشارکت‌کننده<textarea x-model="reason"></textarea></label>
<div class="flex flex-wrap gap-2">
<button type="button" class="primary" :disabled="busy||!complete" @click="save('approve')">تأیید و انتشار</button>
@foreach(['changes'=>'درخواست اصلاح','duplicate'=>'تکراری','reject'=>'رد مشارکت'] as $action=>$label)
<button type="button" class="btn" :disabled="busy||!reason.trim()" @click="save('{{ $action }}')">{{ $label }}</button>
@endforeach
</div>
@else
<label x-show="!details.contribution && details.format==='single'"><input type="checkbox" x-model="details.private"> فقط برای من (خصوصی)</label>
<label><input type="checkbox" x-model="rights"> مجوز انتشار همه آثار را دارم.</label>
<div class="flex flex-wrap items-center gap-3">
<button type="button" class="primary" :disabled="busy||!complete||!rights" @click="save(details.contribution?'submit':'publish')" x-text="details.contribution?'ارسال برای بررسی':details.format==='single'?(details.private?'ذخیره خصوصی':'انتشار آهنگ'):'انتشار آلبوم'"></button>
<button type="button" class="btn" :disabled="busy||!complete" @click="save('draft')">ذخیره پیش‌نویس</button>
<small class="text-muted" x-text="notice"></small>
<p class="text-sm text-muted" x-show="active">تا پایان انتقال فایل‌ها این صفحه را باز نگه دارید.</p>
</div>
@endif
</section>
<p role="alert" class="fixed inset-x-4 bottom-24 z-40 mx-auto max-w-xl rounded bg-orange-950 p-3 text-orange-100" x-show="error" @click="error=''" x-text="error"></p>
</form>
</div>
</x-layout>
