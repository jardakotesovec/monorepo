#!/bin/sh
# Serves an application as a real server does, with nginx or Apache and with PHP-FPM, until it is stopped:
#
#   sh packages/core/tests/installation/web-server.sh {nginx|apache} {directory of the application} {port} [/below]
#
# nginx gets the configuration that docs/refactor/operation.md shows, so that what stands there is tried. Apache reads the
# .htaccess, and can have the application below a directory of its site. PHP_FPM is the program, if it has another name.
set -eu
kind=$1 application=$(cd "$2" && pwd) port=$3 below=${4:-}
document=$(cd "$(dirname "$0")/../../../.." && pwd)/docs/refactor/operation.md
work=$(mktemp -d)
socket=$work/fpm.sock
fpm= server=
trap 'kill $fpm $server 2> /dev/null; wait $fpm $server 2> /dev/null; rm -rf "$work"' EXIT
trap 'exit 0' INT TERM

find_program() { for name in "$@"; do command -v "$name" && return; done; echo "None of these is installed: $*" >&2; exit 1; }

cat > "$work/fpm.conf" <<CONFIG
[global]
error_log = $work/fpm.log
[www]
listen = $socket
pm = static
pm.max_children = 4
clear_env = no
CONFIG
"$(find_program ${PHP_FPM:-php-fpm php-fpm8.4})" --nodaemonize --fpm-config "$work/fpm.conf" &
fpm=$!

if [ "$kind" = nginx ]; then
    program=$(find_program nginx)
    # Its files of types and parameters are beside its own configuration.
    settings=$(dirname "$("$program" -V 2>&1 | sed -n 's/.*--conf-path=\([^ ]*\).*/\1/p')")
    {
        printf 'daemon off;\npid %s/nginx.pid;\nerror_log %s/error.log;\nevents {}\nhttp {\ninclude %s/mime.types;\naccess_log off;\n' "$work" "$work" "$settings"
        for directory in client_body fastcgi proxy scgi uwsgi; do echo "${directory}_temp_path $work/$directory;"; done
        word=$(sed -n 's/.*RewriteRule ^(\([a-z]*\)|site).*/\1/p' "$application/public/.htaccess")
        sed -n '/^    server {$/,/^    }$/p' "$document" | sed -e "s,server_name .*,listen 127.0.0.1:$port;," -e "s,/path/to/ojs,$application," -e "s,(journals|,($word|," \
            -e "s,unix:[^;]*,unix:$socket," -e "s,include fastcgi_params,include $settings/fastcgi_params,"
        echo '}'
    } > "$work/server.conf"
    "$program" -p "$work" -e "$work/error.log" -c "$work/server.conf" &
else
    program=$(find_program apache2 httpd)
    mkdir "$work/site"
    modules=$(for directory in /usr/lib/apache2/modules /usr/libexec/apache2 /usr/lib64/httpd/modules; do [ ! -d $directory ] || echo $directory; done | head -1)
    {
        for module in mpm_prefork authz_core unixd alias dir mime negotiation rewrite proxy proxy_fcgi; do
            printf '<IfModule !%s_module>\nLoadModule %s_module %s/mod_%s.so\n</IfModule>\n' $module $module "$modules" $module
        done
        cat <<CONFIG
ServerRoot $work
ServerName 127.0.0.1
Listen 127.0.0.1:$port
PidFile $work/apache.pid
ErrorLog $work/error.log
DefaultRuntimeDir $work
ProxyTimeout 300
TypesConfig $(for file in /etc/mime.types /etc/apache2/mime.types; do [ ! -f $file ] || echo $file; done | head -1)
$([ -z "$below" ] && echo "DocumentRoot $application/public" || printf 'DocumentRoot %s/site\nAlias %s %s/public\n' "$work" "$below" "$application")
<Directory $application/public>
    AllowOverride All
    Require all granted
    DirectoryIndex index.php
</Directory>
<Files ".ht*">
    Require all denied
</Files>
<FilesMatch "\.php$">
    SetHandler "proxy:unix:$socket|fcgi://localhost"
</FilesMatch>
CONFIG
    } > "$work/server.conf"
    # When it ends, it stops everything in its group of processes. This must not be ours.
    perl -e 'setpgrp; exec @ARGV' "$program" -D FOREGROUND -f "$work/server.conf" &
fi
server=$!
wait $server || { cat "$work/error.log" "$work/fpm.log" >&2; exit 1; }
