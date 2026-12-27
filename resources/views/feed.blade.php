<x-layout title="فید"><div data-list class="mx-auto max-w-4xl"><h1>فید</h1>
@forelse($events as $entry)
@continue(!isset($tracks[$entry->track_id]))
<p class="mb-3 text-muted">{{ $entry->repost?$people[$entry->user_id]->name:$tracks[$entry->track_id]->performer()->name }} {{ $entry->repost?'بازنشر کرد':'منتشر کرد' }}</p>
<x-wave :track="$tracks[$entry->track_id]"/><x-actions :track="$tracks[$entry->track_id]"/>
@empty<p class="notice">هنرمندان محبوبت را دنبال کن تا تازه‌هایشان را اینجا ببینی.</p>@endforelse
{{ $events->links() }}</div></x-layout>
