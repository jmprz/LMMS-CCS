"""Software-only calculation checks; no database, model, labels or private scores."""
import importlib.util
import math
import unittest
from pathlib import Path
spec=importlib.util.spec_from_file_location('sop4_analysis',Path(__file__).with_name('analyze.py'))
module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)

class DescriptiveChecks(unittest.TestCase):
    def test_zero_is_valid_not_missing(self):
        r=module.describe({'0':1,'100':1})
        self.assertEqual(r['n'],2);self.assertEqual(r['mean'],50);self.assertEqual(r['minimum'],0)
        self.assertAlmostEqual(r['sample_sd'],math.sqrt(5000))
    def test_empty_remains_unavailable(self):
        r=module.describe({});self.assertEqual(r['n'],0);self.assertIsNone(r['mean']);self.assertIsNone(r['sample_sd'])
    def test_singleton_sd_is_unavailable(self):
        r=module.describe({'25':1});self.assertIsNone(r['sample_sd']);self.assertEqual(r['iqr'],0)
    def test_linear_quartiles(self):
        r=module.describe({'0':1,'10':1,'20':1,'30':1})
        self.assertEqual((r['q1'],r['median'],r['q3'],r['iqr']),(7.5,15,22.5,15))
    def test_negative_changes_retained(self):
        r=module.describe({'-20':1,'0':1,'10':1});self.assertEqual(r['minimum'],-20);self.assertAlmostEqual(r['mean'],-10/3)
    def test_frequency_repeated_values(self):
        r=module.describe({'10':3,'20':1});self.assertEqual(r['n'],4);self.assertEqual(r['mean'],12.5);self.assertEqual(r['sample_sd'],5)
    def test_invalid_frequency_rejected(self):
        with self.assertRaises(ValueError):module.describe({'10':-1})
    def test_nonfinite_rejected(self):
        with self.assertRaises(ValueError):module.describe({'nan':1})

if __name__=='__main__':unittest.main()
