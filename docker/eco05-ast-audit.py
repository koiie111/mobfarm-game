#!/usr/bin/env python3
"""Воспроизводимая очередь ECO-05: AST и безопасное сопоставление строк.

Запуск из корня: python3 docker/eco05-ast-audit.py OUTPUT_DIR
Требуется Docker Compose и composer install. Результат не является доказательством безопасности.
"""
import csv, difflib, json, re, subprocess, sys
from collections import Counter, defaultdict
from pathlib import Path

root = Path(__file__).resolve().parent.parent
outdir = Path(sys.argv[1]).resolve()
outdir.mkdir(parents=True, exist_ok=True)
revision = subprocess.check_output(['git','rev-parse','HEAD'], cwd=root, text=True).strip()
dirty = bool(subprocess.check_output(['git','status','--porcelain','--untracked-files=no'], cwd=root, text=True).strip())
records = []
rx = re.compile(r'^(inc/[f-zF-Z][^:]*):(\d+):Variable \$(\w+) (?:might not be|is not) defined\.$')
for line in subprocess.check_output(['git', 'show', 'b1ecafdf:docs/plans/refactoring/reports/undefined-vars.txt'], cwd=root, text=True).splitlines():
    m = rx.match(line)
    if m:
        records.append((m[1], int(m[2]), m[3]))
paths = sorted({p for p, _, _ in records})
versions = {}
for path in paths:
    old = subprocess.run(['git','show',f'21516e2:{path}'], cwd=root, capture_output=True, check=True).stdout.decode('utf-8', errors='replace')
    current = root/path
    versions[path] = {'old':old}
    if current.is_file(): versions[path]['current'] = current.read_text(encoding='utf-8', errors='replace')
# vendor is ignored and mounted into tools, no user config or player records included.
infile=root/'vendor/eco05-ast-input.json'; astfile=root/'vendor/eco05-ast-output.json'
infile.write_text(json.dumps(versions,ensure_ascii=False))
subprocess.run(['docker','compose','run','--rm','--no-deps','tools','php','docker/eco05-ast.php','vendor/eco05-ast-input.json','vendor/eco05-ast-output.json'],cwd=root,check=True)
parsed=json.loads(astfile.read_text()); infile.unlink(); astfile.unlink()
terms=re.compile(r'(money|rub|euro|rating|price|cena|стоим|цен[аыуе]|доход|опыт|wallet|кошел|баланс|награ|выигр|заработ|\$rat\b|\$nt\b)',re.I)
maps={}
for path,v in versions.items():
    if 'current' not in v: continue
    a=v['old'].splitlines(); b=v['current'].splitlines()
    blocks=difflib.SequenceMatcher(None,a,b,autojunk=False).get_matching_blocks()
    maps[path]={i+1:j+1 for x,y,n in blocks for i,j in zip(range(x,x+n),range(y,y+n))}
counts=Counter()
by_path=defaultdict(Counter)
with (outdir/'records.csv').open('w',newline='',encoding='utf-8') as f:
    w=csv.writer(f); w.writerow(['path','old_line','variable','current_line','mapping','ast','economic_context','old_expression','current_expression','current_variable_lines'])
    for path,line,var in records:
        cur=maps.get(path,{}).get(line)
        mapping='same-line-content' if cur else ('changed-or-unmapped' if path in maps else 'removed')
        oldp=parsed[path]['old']; old=oldp.get('nodes',{}).get(str(line),{}).get(var,[])
        currentp=parsed[path].get('current',{}); new=currentp.get('nodes',{}).get(str(cur),{}).get(var,[]) if cur else []
        status='parse-error' if 'error' in oldp or 'error' in currentp else ('matched' if old else 'unmatched')
        economy='candidate' if terms.search(' '.join(old+new)) or terms.search(var) else 'review'
        # Expressions are bounded for readable evidence; nodes can contain nested statements.
        clean=lambda v:' | '.join(re.sub(r'\s+',' ',s).strip()[:500] for s in v[:3])
        # Для изменённых строк перечисляем реальные вхождения того же имени; это не автоматическое соответствие.
        current_nodes=currentp.get('nodes') or {}
        locations=[int(n) for n,variables in current_nodes.items() if var in variables]
        locations.sort()
        w.writerow([path,line,var,cur or '',mapping,status,economy,clean(old),clean(new),';'.join(map(str,locations))])
        counts[(mapping,status,economy)]+=1
        by_path[path][mapping]+=1
        by_path[path][economy]+=1
        by_path[path][status]+=1
with (outdir/'summary.txt').open('w',encoding='utf-8') as f:
    f.write(f'Охват inc/f–z (включая подкаталоги): {len(records)} исторических строк, {len(paths)} файлов.\n')
    for key,n in sorted(counts.items()): f.write(f'{n:5} {" / ".join(key)}\n')
    f.write('Совпадение строк и слова — только очередь ручной проверки, не доказательство безопасности.\n')
with (outdir/'coverage.md').open('w',encoding='utf-8') as f:
    f.write('# ECO-05: автоматический индекс f–z\n\n')
    f.write(f'Текущая версия: `{revision}`; незакоммиченные отслеживаемые изменения: {"да" if dirty else "нет"}.\n\n')
    f.write('Исходные предупреждения F-08 сопоставлены с AST коммита `21516e2` и текущими строками по равным строкам diff. ')
    f.write('Совпадение не доказывает неизменность области include; удалённый файл может иметь преемника. ')
    f.write('Поиск денежных слов и AST-окружения строит очередь: все строки требуют ручной сверки, включая столбец «прочие». ')
    f.write('Приоритет ручной проверки: изменённые, удалённые, кандидаты, потом прочие. Файл records.csv с выражениями, номерами и всеми текущими вхождениями каждого имени создаётся рядом с этим отчётом при запуске; вхождение само по себе не доказывает связь.\n\n')
    f.write('| Путь | Строк | Равная строка | Изменено/нет сопоставления | Удалено | Кандидаты | Прочие |\n|---|---:|---:|---:|---:|---:|---:|\n')
    for path,c in sorted(by_path.items()):
        total=c['candidate']+c['review']
        f.write(f"| `{path}` | {total} | {c['same-line-content']} | {c['changed-or-unmapped']} | {c['removed']} | {c['candidate']} | {c['review']} |\n")
print((outdir/'summary.txt').read_text())
