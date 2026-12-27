"""Сопоставить тесты по полному имени, включая набор данных PHPUnit."""
from pathlib import Path
from xml.etree import ElementTree

root = Path(__file__).parent / 'var'


def tests(report, skipped):
    cases = ElementTree.parse(root / (report + '.xml')).iter('testcase')
    return {(case.attrib['class'], case.attrib['name']) for case in cases
            if (case.find('skipped') is not None) == skipped
            and case.find('failure') is None and case.find('error') is None}


pending = tests('primary', True)
for suite in ('numeric', 'real', 'cache-0', 'cache-1'):
    passed = tests(suite, False)
    for name in sorted(pending & passed):
        print(suite, *name)
    pending -= passed
if pending:
    raise SystemExit('Нет успешной проверки для ' + str(sorted(pending)))
