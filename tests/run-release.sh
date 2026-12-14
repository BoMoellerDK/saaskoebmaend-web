#!/usr/bin/env bash
set -euo pipefail

php tests/rss-cache.php
php tests/youtube-review.php

test_temp_dir="${RUNNER_TEMP:-/tmp}"
runtime_file="$test_temp_dir/saaskoebmaend-youtube-runtime-test.json"
server_log="$test_temp_dir/saaskoebmaend-php-server.log"
rss_snapshot_file="$test_temp_dir/saaskoebmaend-rss-snapshot-test.xml"
synthetic_runtime_file="$test_temp_dir/saaskoebmaend-youtube-runtime-synthetic.json"
synthetic_server_log="$test_temp_dir/saaskoebmaend-php-server-synthetic.log"
synthetic_rss_snapshot_file="$test_temp_dir/saaskoebmaend-rss-snapshot-synthetic.xml"
fallback_runtime_file="$test_temp_dir/saaskoebmaend-youtube-runtime-fallback.json"
fallback_server_log="$test_temp_dir/saaskoebmaend-php-server-fallback.log"
fallback_rss_snapshot_file="$test_temp_dir/saaskoebmaend-rss-snapshot-fallback.xml"
fixture_root="$PWD/tests/fixtures"
export SAASKOBMAEND_YOUTUBE_THUMBNAIL_PROBE_URL="file://$fixture_root/youtube-thumbnails/"
export SAASKOBMAEND_YOUTUBE_WATCH_URL_PREFIX="file://$fixture_root/synthetic-youtube-watch-"
export SAASKOBMAEND_APPLE_LOOKUP_URL="file://$fixture_root/synthetic-apple-lookup.json"
server_pids=()

cleanup_servers() {
  for running_pid in "${server_pids[@]}"; do
    kill "$running_pid" 2>/dev/null || true
  done
}
trap cleanup_servers EXIT

wait_for_server() {
  local server_url="$1"
  local log_file="$2"
  local server_ready=0
  for attempt in {1..20}; do
    if curl --fail --silent "$server_url" >/dev/null; then
      server_ready=1
      break
    fi
    sleep 0.25
  done
  if [[ "$server_ready" != "1" ]]; then
    echo "Testserveren startede ikke: $server_url"
    sed -n '1,160p' "$log_file"
    exit 1
  fi
}

SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$runtime_file" \
SAASKOBMAEND_YOUTUBE_FEED_URL='file:///dev/null' \
SAASKOBMAEND_YOUTUBE_PAGE_URL='file:///dev/null' \
SAASKOBMAEND_RSS_URL="file://$PWD/data/podcast-rss-fallback.xml" \
SAASKOBMAEND_RSS_SNAPSHOT_FILE="$rss_snapshot_file" \
SAASKOBMAEND_CACHE_NAMESPACE="release-test-$$" \
php -S 127.0.0.1:8877 -t public_html tests/router.php >"$server_log" 2>&1 &
server_pid=$!
server_pids+=("$server_pid")
wait_for_server 'http://127.0.0.1:8877/' "$server_log"

SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$runtime_file" php tests/release.php

SAASKOBMAEND_RSS_URL="file://$fixture_root/synthetic-rss.xml" \
SAASKOBMAEND_RSS_SNAPSHOT_FILE="$synthetic_rss_snapshot_file" \
SAASKOBMAEND_YOUTUBE_FEED_URL="file://$fixture_root/synthetic-youtube.xml" \
SAASKOBMAEND_YOUTUBE_PAGE_URL="file://$fixture_root/synthetic-youtube-durations.html" \
SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$synthetic_runtime_file" \
SAASKOBMAEND_CACHE_NAMESPACE="synthetic-test-$$" \
php -S 127.0.0.1:8878 -t public_html tests/router.php >"$synthetic_server_log" 2>&1 &
synthetic_server_pid=$!
server_pids+=("$synthetic_server_pid")
wait_for_server 'http://127.0.0.1:8878/' "$synthetic_server_log"

SAASKOBMAEND_TEST_BASE_URL='http://127.0.0.1:8878' \
SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$synthetic_runtime_file" \
SAASKOBMAEND_PREVIOUS_CLIP_ID='WatchClip99' \
php tests/synthetic-youtube.php

SAASKOBMAEND_RSS_URL="file://$fixture_root/synthetic-rss.xml" \
SAASKOBMAEND_RSS_SNAPSHOT_FILE="$fallback_rss_snapshot_file" \
SAASKOBMAEND_YOUTUBE_FEED_URL='file:///dev/null' \
SAASKOBMAEND_YOUTUBE_PAGE_URL="file://$fixture_root/synthetic-youtube-page.html" \
SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$fallback_runtime_file" \
SAASKOBMAEND_CACHE_NAMESPACE="fallback-test-$$" \
SAASKOBMAEND_APPLE_LOOKUP_URL='file:///dev/null' \
php -S 127.0.0.1:8879 -t public_html tests/router.php >"$fallback_server_log" 2>&1 &
fallback_server_pid=$!
server_pids+=("$fallback_server_pid")
wait_for_server 'http://127.0.0.1:8879/' "$fallback_server_log"

SAASKOBMAEND_TEST_BASE_URL='http://127.0.0.1:8879' \
SAASKOBMAEND_YOUTUBE_RUNTIME_FILE="$fallback_runtime_file" \
SAASKOBMAEND_EXPECTED_VIDEO_ID='PgFallback1' \
SAASKOBMAEND_EXPECTED_YOUTUBE_SOURCE='kanalside-fallbacken' \
SAASKOBMAEND_EXPECTED_YOUTUBE_VIEWS='1200' \
SAASKOBMAEND_EXPECTED_THUMBNAIL='hqdefault' \
php tests/synthetic-youtube.php
