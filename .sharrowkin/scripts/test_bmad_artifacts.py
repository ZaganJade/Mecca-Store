"""Regression checks for the readiness verifier; temporary copies only, never edit project output."""
import contextlib
import io
from pathlib import Path
import re
import shutil
import tempfile
import unittest
from unittest.mock import patch

import verify_bmad_readiness as gate


class ArtifactChecks(unittest.TestCase):
    def test_story_criteria_parsed_with_ids(self):
        source = ('## Acceptance Criteria\n\n1. **AC-6.3** Event unik.\n2. **AC-S.1** Scaffold.\n\n## Tasks\n')
        self.assertEqual(gate.story_criteria(source), [('AC-6.3', 'Event unik.'), ('AC-S.1', 'Scaffold.')])

    def test_empty_or_missing_criteria_rejected(self):
        for source in ('# Story only', '## Acceptance Criteria\n\n## Tasks\n'):
            with self.subTest(source=source), self.assertRaises(ValueError):
                gate.story_criteria(source)

    def _run_on_copy(self, mutate=None):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            plan, impl = root / 'planning', root / 'implementation'
            shutil.copytree(gate.PLAN, plan)
            shutil.copytree(gate.IMPL, impl)
            manifest = root / '_bmad/_config/manifest.yaml'
            manifest.parent.mkdir(parents=True)
            manifest.write_text('installation: test', encoding='utf-8')
            if mutate:
                mutate(plan, impl)
            with patch.object(gate, 'ROOT', root), patch.object(gate, 'PLAN', plan), patch.object(gate, 'IMPL', impl):
                with contextlib.redirect_stdout(io.StringIO()):
                    result = gate.main()
            return result, list(gate.checks)

    def test_current_artifacts_pass(self):
        result, checks = self._run_on_copy()
        self.assertEqual([c for c in checks if not c[1]], [])
        self.assertEqual(result, 0)

    def test_status_mismatch_fails_integrity(self):
        def mutate(plan, impl):
            f = impl / 'sprint-status.yaml'
            updated, count = re.subn(
                r'^(  1-1-registrasi-login-dan-logout: )(\S+)$',
                lambda match: match[1] + ('review' if match[2] == 'done' else 'done'),
                f.read_text(encoding='utf-8'), flags=re.M)
            self.assertEqual(count, 1)
            f.write_text(updated, encoding='utf-8')
        result, checks = self._run_on_copy(mutate)
        self.assertEqual(result, 1)
        self.assertTrue(any(not ok and name == 'Status sync 1.1' for name, ok, _ in checks))

    def test_dropped_ac_fails_coverage(self):
        def mutate(plan, impl):
            f = next((impl / 'stories').glob('6-2-*.md'))
            f.write_text(f.read_text(encoding='utf-8').replace('**AC-6.3**', '**AC-X.3**'), encoding='utf-8')
        result, checks = self._run_on_copy(mutate)
        self.assertEqual(result, 1)
        self.assertTrue(any(not ok and name == 'Legacy PBI AC covered once' for name, ok, _ in checks))

    def test_semantic_fail_blocks_readiness(self):
        def mutate(plan, impl):
            f = plan / 'implementation-readiness.md'
            f.write_text(f.read_text(encoding='utf-8').replace('## Verdict: PASS', '## Verdict: FAIL'), encoding='utf-8')
        result, checks = self._run_on_copy(mutate)
        self.assertEqual(result, 1)
        self.assertTrue(all(ok for _, ok, _ in checks))


if __name__ == '__main__':
    unittest.main()
