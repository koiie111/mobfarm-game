import importlib.util
import json
import tempfile
import unittest
from pathlib import Path

MODULE = Path(__file__).resolve().parents[1] / "ops" / "daily-log-summary.py"
spec = importlib.util.spec_from_file_location("daily_log_summary", MODULE)
summary_module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(summary_module)


class DailySummaryTest(unittest.TestCase):
    def test_only_new_safe_counts_are_reported(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            logs = root / "logs"
            logs.mkdir()
            state = root / "state.json"
            secret = "player@example.invalid?token=do-not-leak"
            (logs / "error.log").write_text("[26-Dec-2026 03:00:00 UTC] " + json.dumps({"kind": "php_error", "severity": 2, "message": secret}) + "\n")
            (logs / "access.log").write_text('"GET" "/" 503 "' + "a" * 32 + '"\n')
            report, saved = summary_module.collect(logs, state)
            state.write_text(json.dumps(saved))
            self.assertIn("warning=1", report)
            self.assertIn("HTTP 5xx: 1", report)
            self.assertNotIn(secret, report)
            again, _ = summary_module.collect(logs, state)
            self.assertIn("error.log: 0", again)

    def test_reads_tail_across_copytruncate_and_counts_missing_request_id(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            state = root / "state.json"
            log = root / "access.log"
            log.write_text('"GET" "/" 200 "-"\n')
            _, saved = summary_module.collect(root, state)
            state.write_text(json.dumps(saved))
            (root / "access.log.1").write_text(log.read_text() + '"GET" "/" 503 "-"\n')
            log.write_text('"GET" "/new" 502 "-"\n"HEAD" "/" 200 "-"\n')
            report, saved = summary_module.collect(root, state)
            self.assertIn("access.log: 3", report)
            self.assertIn("HTTP 5xx: 2", report)
            state.write_text(json.dumps(saved))
            self.assertIn("HTTP 5xx: 0", summary_module.collect(root, state)[0])


if __name__ == "__main__":
    unittest.main()
