"""Проверки настроек кэширования и доступности статики без Docker."""
import struct
import unittest
import zlib
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]


class StaticPerformanceTest(unittest.TestCase):
    def test_htaccess_compresses_text_and_caches_static_files(self):
        rules = (ROOT / 'htaccess.txt').read_text()
        self.assertIn('AddOutputFilterByType DEFLATE text/html text/css application/javascript', rules)
        self.assertIn('ExpiresActive On', rules)
        self.assertIn('access plus 30 days', rules)
        self.assertIn('max-age=2592000', rules)

    def test_maintenance_response_is_retryable_and_page_keeps_copy(self):
        index = (ROOT / 'public/index.php').read_text()
        self.assertRegex(index, r"http_response_code\(503\);\s*header\('Retry-After: 300'\);")
        page = (ROOT / 'oshubka.html').read_text()
        self.assertLess(len(page.encode()), 5 * 1024)
        for phrase in ('Сервер игры временно недоступен.', 'Администрация сайта приносит извинения'):
            self.assertIn(phrase, page)

    def test_optimized_png_assets_have_valid_chunks_and_scanlines(self):
        for name in ('images/forest/skrin.png', 'images/pets/151.png', 'images/ferma/logo_vin.png'):
            with self.subTest(asset=name):
                data = (ROOT / name).read_bytes()
                self.assertEqual(b'\x89PNG\r\n\x1a\n', data[:8])
                offset = 8
                idat = []
                ended = False
                while offset < len(data):
                    length = struct.unpack('>I', data[offset:offset + 4])[0]
                    kind = data[offset + 4:offset + 8]
                    chunk = data[offset + 8:offset + 8 + length]
                    crc = struct.unpack('>I', data[offset + 8 + length:offset + 12 + length])[0]
                    self.assertEqual(zlib.crc32(kind + chunk) & 0xffffffff, crc)
                    if kind == b'IDAT':
                        idat.append(chunk)
                    offset += length + 12
                    if kind == b'IEND':
                        ended = True
                        break
                self.assertTrue(ended)
                self.assertTrue(zlib.decompress(b''.join(idat)))


if __name__ == '__main__':
    unittest.main()
