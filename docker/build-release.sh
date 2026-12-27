#!/bin/sh
# OPS-02: архив только из опубликованного Git-коммита, без данных установки.
set -eu
if [ "$#" -lt 1 ] || [ "$#" -gt 2 ]; then
    echo "Использование: sh docker/build-release.sh ПУТЬ.tar.gz [COMMIT]" >&2
    exit 2
fi
root=$(git rev-parse --show-toplevel)
cd "$root"
python3 - "$1" "${2:-HEAD}" <<'PY'
import gzip
import os
from pathlib import Path, PurePosixPath
import re
import shutil
import subprocess
import sys
import tempfile

output = Path(sys.argv[1]).absolute()
ref = sys.argv[2]
commit = subprocess.check_output(['git', 'rev-parse', '--verify', '--end-of-options', ref + '^{commit}'], text=True).strip()
raw = subprocess.check_output(['git', 'ls-tree', '-rz', '--full-tree', commit])
roots = {'inc', '_cron', 'images', 'img', 'zags', 'zver'}
root_files = {'oshubka.html', 'htaccess.txt'}
public_files = {'index.php', 'guest.php', 'toponline.php', 'main.css', 'favicon.ico'}
asset_roots = {'images', 'img', 'zver'}
asset_suffixes = {'.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg', '.ico', '.css'}
private_images = {'avatars', 'photos', 'photo', 'foto', 'ava_pet', 'petphoto', 'kollxoz'}
files = []
for entry in raw.split(b'\0'):
    if not entry:
        continue
    meta, raw_path = entry.split(b'\t', 1)
    mode, kind, _ = meta.split(b' ', 2)
    name = os.fsdecode(raw_path)
    path = PurePosixPath(name)
    parts = path.parts
    if any(part.startswith('.') for part in parts):
        continue
    if parts[0] == 'public':
        if len(parts) == 2 and parts[1] in asset_roots:
            target = subprocess.check_output(['git', 'cat-file', 'blob', commit + ':' + name])
            if mode != b'120000' or target != ('../' + parts[1]).encode():
                raise SystemExit('Неверная ссылка на каталог статики: ' + name)
            files.append(name)
            continue
        allowed = (len(parts) == 2 and parts[1] in public_files) or bool(
            re.fullmatch(r'public/(?:inc/(?:Pet|pekar)/[1-5]|zags/img)\.png', name))
    elif len(parts) == 1:
        allowed = name in root_files
    else:
        allowed = parts[0] in roots
    if not allowed:
        continue
    if parts[0] == 'images' and len(parts) > 1 and parts[1].lower() in private_images:
        continue
    if len(parts) == 3 and parts[:2] == ('images', 'icons') and re.fullmatch(r'\d+\.(?:png|gif|jpe?g|webp)', parts[2], re.I):
        continue
    if name != 'inc/config.php' and (re.fullmatch(r'config(?:[._-].*)?\.php', path.name, re.I) or path.name.lower() == 'cron_key.php'):
        continue
    suffix = path.suffix.lower()
    if parts[0] in asset_roots:
        if suffix not in asset_suffixes and name != 'images/htaccess.txt':
            continue
    elif len(parts) > 1 and suffix not in {'.php', '.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg', '.css', '.ico'}:
        continue
    if kind != b'blob' or mode not in (b'100644', b'100755'):
        raise SystemExit('Релиз содержит неподдерживаемую ссылку или объект: ' + name)
    files.append(name)
if not {'public/index.php', 'inc/config.php', 'htaccess.txt', 'public/images', 'public/img', 'public/zver'}.issubset(files):
    raise SystemExit('В коммите нет обязательных файлов приложения.')
if not output.parent.is_dir():
    raise SystemExit('Каталог для архива не существует.')
fd, temporary = tempfile.mkstemp(prefix='.mobfarm-release-', dir=output.parent)
try:
    with os.fdopen(fd, 'wb') as target:
        with gzip.GzipFile(filename='', mode='wb', fileobj=target, mtime=0) as archive:
            process = subprocess.Popen(['git', '--literal-pathspecs', 'archive', '--format=tar', '--prefix=mobfarm/', commit, '--', *files], stdout=subprocess.PIPE)
            assert process.stdout is not None
            with process.stdout:
                shutil.copyfileobj(process.stdout, archive)
            if process.wait() != 0:
                raise RuntimeError('git archive завершился с ошибкой')
        target.flush()
        os.fsync(target.fileno())
    # Атомарно создаём только новый файл; существующий релиз не перезаписываем.
    os.link(temporary, output)
finally:
    os.unlink(temporary)
print('Релиз собран из коммита ' + commit + ': ' + str(output))
PY
