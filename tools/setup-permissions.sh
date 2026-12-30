#!/bin/sh
# Memberi Apache dan worker akses bersama ke antrean serta hasil batch PDF (macOS dan Linux).
# Pemakaian: sh tools/setup-permissions.sh [user_apache] [user_worker]
set -eu

root=$(cd "$(dirname "$0")/.." && pwd)
if [ "$(uname)" = Darwin ]; then default_apache=daemon; else default_apache=www-data; fi
apache=${1:-$default_apache}
worker=${2:-${SUDO_USER:-$(id -un)}}

for dir in "$root/application/cache/print_batch_jobs" "$root/uploads/print-batch"; do
    mkdir -p "$dir"
    for user in "$apache" "$worker"; do
        if [ "$(uname)" = Darwin ]; then
            chmod +a "user:$user allow list,search,add_file,add_subdirectory,delete_child,read,write,append,execute,delete,readattr,writeattr,readextattr,writeextattr,readsecurity,file_inherit,directory_inherit" "$dir"
        else
            setfacl -m "u:$user:rwx" -m "d:u:$user:rwx" -m d:m::rwx "$dir"
        fi
    done
    echo "Izin terpasang: $dir ($apache, $worker)"
done
