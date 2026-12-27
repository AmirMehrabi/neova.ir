@props(['artist'])
@if($artist instanceof \App\Models\Artist)
@if(!$artist->manages(auth()->user()))
@php($subscribed=auth()->check() && $artist->followers()->whereKey(auth()->id())->exists())
<form method="post" action="{{ $artist->url() }}/follow" @submit="if(!guard()) $event.preventDefault()">@csrf<input type="hidden" name="remove" value="{{ (int)$subscribed }}"><button class="btn">{{ $subscribed?'لغو دنبال کردن':'دنبال کردن' }}</button></form>
@endif
@elseif(auth()->id()!==$artist->id)
<button class="rounded-sm border px-2.5 py-1.5 text-xs font-bold" @click="follow({{ $artist->id }})" :class="following.includes({{ $artist->id }})?'border-white/30':'bg-white text-black'" x-text="following.includes({{ $artist->id }})?'دنبال می‌کنی':'دنبال کردن'"></button>
@endif
