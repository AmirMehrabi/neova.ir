<?php

return ['audio_mb' => (int) env('AUDIO_MB', 100), 'image_mb' => (int) env('IMAGE_MB', 5), 'seconds' => (int) env('AUDIO_SECONDS', 3600), 'tags' => (int) env('TRACK_TAGS', 10), 'playlist' => (int) env('PLAYLIST_LIMIT', 500), 'ffmpeg' => env('FFMPEG', 'ffmpeg'), 'ffprobe' => env('FFPROBE', 'ffprobe')];
