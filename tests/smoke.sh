# Smoke test, run from the project root:
#   docker run --rm --network none -v "${PWD}:/app:ro" php:8.5-cli bash /app/tests/smoke.sh
cp -r /app /tmp/y && rm -rf /tmp/y/.git /tmp/y/conf/config.environment.php /tmp/y/cache
mkdir -p "/tmp/films/Action" /tmp/bin && touch "/tmp/films/Test <b> & co (2001).mkv"
printf '#!/bin/sh\ncat /app/tests/ffmpeg-info.txt\n' > /tmp/bin/ffmpeg && chmod +x /tmp/bin/ffmpeg
cd /tmp/y && php -d display_errors=1 -d error_reporting=E_ALL -S 127.0.0.1:8000 >/tmp/server.log 2>&1 &
sleep 1; cd /tmp/y
U=http://127.0.0.1:8000/index.php
J=/tmp/jar
req() { echo "== $1"; shift; curl -s -c $J -b $J -D /tmp/h -o /tmp/o "$@"; grep -iE '^(HTTP|Location)' /tmp/h | tr -d '\r'; sed 's/<[^>]*>//g' /tmp/o | grep -E '^(Fatal error|Warning|Deprecated|Parse error|Notice)|^Exception|Uncaught' | cut -c1-260 | sort -u; }
has() { grep -qF -- "$1" /tmp/o && echo "ok: $1" || echo "MISSING: $1"; }
req "first visit -> config" "$U"; has ADMIN_PASSWORD
req "bad ffmpeg refused" --data-urlencode 'FFMPEG_BINARY=/bin/sh;x/ffmpeg' -d action=cfg_save -d ADMIN_PASSWORD=pw -d I18N_LNG=fr "$U"; test -f conf/config.environment.php && echo "FAIL config written"
req "save config" -d action=cfg_save -d ADMIN_PASSWORD=pw -d I18N_LNG=fr --data-urlencode "TMDB_API_KEY=a\";system('id');//\$x" -d FFMPEG_BINARY=/tmp/bin/ffmpeg --data-urlencode 'DATA_VIDEO_PATHS=/tmp/films' "$U"
cat conf/config.environment.php; echo; php -l conf/config.environment.php
req "config page" "$U?action=cfg"; has '&quot;;system'
rm $J; req "anonymous blocked" "$U?action=t&fid=../..&fn=x&fidx=0&path=/&media=video&pid=0"; has LOGIN_PASSWORD
req "wrong password" -d LOGIN_PASSWORD=no "$U"; has LOGIN_PASSWORD
req "login" -d LOGIN_PASSWORD=pw "$U"
grep -i 'set-cookie' /tmp/h
N='Test <b> & co (2001).mkv'; ID=$(printf %s "$N" | md5sum | cut -c1-32)
FILE="media=video&pid=0&path=%2F&fidx=0&fid=../..&fn=$(php -r 'echo rawurlencode($argv[1]);' "$N")"
mkdir -p cache/movies/$ID
cat > cache/movies/$ID/detail.json <<J1
{"id":1,"title":"T <script>","original_title":"O","overview":"é","poster_path":"/p.jpg","release_date":"2001-01-01","vote_average":7.2,"imdb_id":"tt1","genres":[{"id":28,"name":"Action"}]}
J1
echo '{"cast":[{"name":"N","character":"C"}],"crew":[{"job":"Director","name":"D"}]}' > cache/movies/$ID/cast.json
echo '{"backdrops":[]}' > cache/movies/$ID/images.json
echo '{"results":[{"id":1}]}' > cache/movies/$ID/search.json
req "folder" "$U"; has 'T &lt;script&gt;'; has 'Test &lt;b&gt; &amp; co'
req "codec (ffmpeg)" "$U?action=rc&$FILE"; cat cache/movies/$ID/codec.json; echo
req "detail" "$U?action=d&$FILE"; has '720p'; has '<b>N</b><small>C</small>'
req "viewed" "$U?action=sv&$FILE"; ls cache/movies/$ID/viewed.json
req "build index" "$U?action=bi"; req "categories" "$U?action=sc"; has 'Action (1)'
req "category" "$U?action=sc&id=28"; has 'T &lt;script&gt;'
req "duplicates" "$U?action=sd"; req "unknown" "$U?action=su"; req "clean cache" "$U?action=cc"
req "subfolder" "$U?media=video&pid=0&path=%2FAction%2F"
req "traversal path" "$U?media=video&pid=0&path=%2F..%2F..%2Fetc%2F"; has 'T &lt;script&gt;'
req "junk params" "$U?media[]=x&pid=abc&action=d"
req "disconnect" "$U?action=t&$FILE"; ls cache/movies; test -f index.php && echo "app intact"
echo "== server log"; grep -E 'Warning|Fatal|Deprecated|Notice' /tmp/server.log | sed 's/.*PHP //' | sort | uniq -c | head -30
