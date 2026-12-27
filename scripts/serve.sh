#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/../public"
exec php -d upload_max_filesize=102M -d post_max_size=110M -d memory_limit=384M -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
