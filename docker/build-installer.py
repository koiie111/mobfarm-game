"""Собрать отдельный архив для установки и обновления через браузер из проверенного коммита."""
import argparse
import hashlib
import io
import json
import re
import subprocess
import tarfile
import tempfile
from pathlib import Path


def initial_sql(seed):
    # В конце фикстуры идут тестовые аккаунты. В архив попадают только
    # определения таблиц и разрешённые открытые справочники до этой границы.
    marker = '-- Поля профилей заданы синтетически, включая числовые varchar.'
    if seed.count(marker) != 1:
        raise ValueError('Изменился формат фикстуры. Проверьте разделение данных.')
    sql = seed.split(marker)[0].split('\n', 1)[1]
    catalogs = set('''kolhoz_plant kolhoz_plant2 kolhoz_plant_sh kolhoz_pet kolhoz_tree
        kolhoz_soil kolhoz_soil2 kolhoz_soil_sh kolhoz_fish kolhoz_level kolhoz_gift
        kolhoz_gift_cat kolhoz_smiles chat_vopros kolhoz_korm kolhoz_works adminka'''.split())
    targets = re.findall(r'^INSERT INTO `(\w+)` ', sql, re.M)
    if (len(targets) != sql.count('INSERT INTO ') or set(targets) != catalogs
            or 'CREATE TABLE `kolhoz_user`' not in sql
            or re.search(r'^(?:UPDATE|DELETE|REPLACE|DROP|TRUNCATE|USE)\b', sql, re.M | re.I)):
        raise ValueError('Состав начальной базы изменился. Проверьте справочники.')
    return sql.encode()


def build(output, ref):
    root = Path(__file__).resolve().parents[1]

    def git(*args):
        return subprocess.check_output(['git', *args], cwd=root)

    rev = git('rev-parse', '--verify', '--end-of-options', ref + '^{commit}').decode().strip()

    def blob(path):
        return git('cat-file', 'blob', rev + ':' + path)

    with tempfile.TemporaryDirectory(dir=output.parent) as tmp:
        clean = Path(tmp) / 'release.tar.gz'
        subprocess.run(['sh', 'docker/build-release.sh', clean, rev], cwd=root, check=True)
        result = Path(tmp) / 'installer.tar.gz'
        with tarfile.open(clean) as source, tarfile.open(result, 'w:gz') as archive:
            def add(name, data=None):
                entry = tarfile.TarInfo('mobfarm/' + name)
                if data is None:
                    entry.type, entry.mode = tarfile.DIRTYPE, 0o755
                else:
                    entry.size, entry.mode = len(data), 0o644
                archive.addfile(entry, io.BytesIO(data) if data else None)

            for item in source:
                archive.addfile(item, source.extractfile(item) if item.isfile() else None)
            for name in ('avatars', 'photos', 'ava_pet', 'PetPhoto', 'kollxoz'):
                add('images/' + name)
            add('session.txt', b'')
            add('public/.htaccess', blob('htaccess.txt'))
            add('images/.htaccess', blob('images/htaccess.txt'))
            add('public/install.php', blob('installer/web.php'))
            add('public/install.js', blob('installer/install.js'))
            add('installer/setup.php', blob('installer/setup.php'))
            add('installer/upgrade.php', blob('installer/upgrade.php'))
            base = initial_sql(blob('tests/fixtures/seed.sql').decode())
            add('installer/base.sql', base)
            checksums = {'base.sql': hashlib.sha256(base).hexdigest()}
            for path in git('ls-tree', '-r', '--name-only', rev, 'migrations').decode().splitlines():
                if not re.fullmatch(r'migrations/(?:[0-9]{4}_\w+\.(?:php|sql)|support/\w+\.php)', path):
                    raise ValueError('Неизвестный файл миграций: ' + path)
                data = blob(path)
                checksums[path] = hashlib.sha256(data).hexdigest()
                add('installer/' + path, data)
            add('installer/files.json', json.dumps(checksums, sort_keys=True).encode())
        output.hardlink_to(result)
    print(f'Архив установки {rev[:8]} готов: {output}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('output', type=Path)
    parser.add_argument('ref', nargs='?', default='HEAD')
    args = parser.parse_args()
    build(args.output.absolute(), args.ref)
