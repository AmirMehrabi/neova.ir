<dialog x-ref="modal" @close="mode=''" class="m-auto max-h-[80vh] w-[min(94vw,420px)] overflow-y-auto rounded-xl bg-panel p-6 text-white backdrop:bg-black/70">
<div class="mb-5 flex items-center justify-between"><h2 x-text="heading"></h2><button @click="close()" aria-label="بستن"><x-icon name="x"/></button></div>
<div x-show="mode==='auth'" class="space-y-4"><p>برای ادامه وارد نوا شو.</p><a class="primary" :href="'/login?next='+encodeURIComponent(returnPath)">ورود</a> <a :href="'/register?next='+encodeURIComponent(returnPath)">ساخت حساب کاربری</a></div>
<div x-show="mode==='options'" class="grid gap-3">
<a class="btn" :href="selected?.url">مشاهدهٔ آهنگ</a>
<button class="btn" @click="enqueue(selected,true)">پخش بعدی</button>
<button class="btn" @click="enqueue(selected)">افزودن به صف پخش</button>
<button x-show="!selected?.private" class="btn" @click="react('like',selected)" x-text="liked.includes(selected?.id)?'لغو پسند':'پسندیدن'"></button>
<button x-show="!selected?.private" class="btn" @click="react('repost',selected)" x-text="reposted.includes(selected?.id)?'لغو بازنشر':'بازنشر'"></button>
<button x-show="!selected?.private" class="btn" @click="share(selected)">کپی پیوند</button>
<button class="btn" @click="if(guard())open('lists','افزودن به لیست پخش')">افزودن به لیست پخش</button>
</div>
<div x-show="mode==='lists'" class="grid gap-3">
<template x-for="p in lists"><button class="btn" @click="addTo(p)" x-text="p.title"></button></template>
<button class="primary" @click="createList(selected)">+ ساخت مجموعه</button></div>
<template x-if="mode==='create'"><x-list-form/></template>
<form x-show="mode==='report'" @submit.prevent="sendReport($el)" class="space-y-4">
<select name="kind">@foreach(['هرزنامه','آزار','حقوق مؤلف','جعل هویت','محتوای نامناسب','سایر'] as $kind)<option>{{ $kind }}</option>@endforeach</select>
<textarea placeholder="توضیحات" name="description" maxlength="900"></textarea><button class="primary">ارسال گزارش</button></form>
<div x-show="mode==='queue'">
<template x-for="(t,i) in queue" :key="t.id"><div class="mb-4 flex items-center gap-4"><button class="min-w-0 flex-1 truncate text-start" :class="current?.id===t.id&&'text-accent'" @click="start(t);close()" x-text="t.title"></button><button @click="move(i,-1)" :disabled="!i">↑</button><button @click="move(i,1)" :disabled="i===queue.length-1">↓</button><button @click="remove(i)" aria-label="حذف از صف"><x-icon name="x"/></button></div></template>
<button class="btn" @click="stop();close()">پاک کردن صف</button>
</div>
</dialog>
