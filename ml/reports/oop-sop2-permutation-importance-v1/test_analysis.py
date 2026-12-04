"""Software-only permutation/scoring checks. No estimator fits or database access."""
import importlib.util
import unittest
from pathlib import Path
from types import SimpleNamespace
import numpy as np
import pandas as pd

spec=importlib.util.spec_from_file_location('sop2',Path(__file__).with_name('analysis.py'))
module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)

class PermutationChecks(unittest.TestCase):
    def test_reproducible_and_candidate_independent_orders(self):
        a,orders=module.permutation_orders(1,'quiz_avg',9)
        b,again=module.permutation_orders(1,'quiz_avg',9)
        self.assertEqual(a,b);np.testing.assert_array_equal(orders,again)
        self.assertEqual(orders.shape,(100,9))
        for row in orders:self.assertEqual(sorted(row.tolist()),list(range(9)))
    def test_fold_and_feature_substreams_are_distinct(self):
        seeds=[module.permutation_orders(f,k,8)[0] for f,k in [(1,'quiz_avg'),(2,'quiz_avg'),(1,'task_avg')]]
        self.assertEqual(len(set(seeds)),3)
    def test_shuffle_preserves_zero_missing_and_original(self):
        original=np.array([0.,np.nan,0.,25.,50.,75.,100.,25.]);before=original.copy()
        _,orders=module.permutation_orders(1,'task_avg',8)
        for order in orders:
            changed=original[order]
            self.assertEqual(np.isnan(changed).sum(),1);self.assertEqual((changed==0).sum(),2)
            np.testing.assert_array_equal(np.sort(changed),np.sort(original))
        np.testing.assert_array_equal(original,before)
    def test_vectorized_scores_match_original_scorer(self):
        y=np.array([0,1,0,1,0,1]);pred=np.array([[0,1,1,0,0,1],[0,0,0,0,0,0],[1,1,1,1,1,1]])
        score=np.array([[.1,.5,.5,.2,-1.,.9],[0,0,0,0,0,0],[-2,-1,0,1,2,3.]])
        values=module.score_many(y,pred,score)
        for i in range(3):
            expected=module.ten.metrics(y,pred[i],score[i])
            for metric in module.ten.METRICS:self.assertAlmostEqual(expected[metric],values[metric][i],places=14)
    def test_auc_ties_equal_half(self):
        y=np.array([0,1]);v=module.score_many(y,np.array([[0,0]]),np.array([[.5,.5]]))
        self.assertEqual(v['roc_auc'][0],.5);self.assertEqual(v['precision'][0],0)
    def test_single_class_scoring_rejected(self):
        with self.assertRaises(ValueError):module.score_many(np.array([0,0]),np.array([[0,0]]),np.array([[.1,.1]]))
    def test_constant_column_mechanically_unchanged(self):
        _,orders=module.permutation_orders(1,'constant',8)
        source=np.zeros(8)
        for row in orders:np.testing.assert_array_equal(source[row],source)
    def test_prediction_guard_blocks_fit_and_sampling(self):
        class Step:
            def fit(self,*args):return 'should not run'
            def fit_resample(self,*args):return 'should not run'
        class Pipe:
            def fit(self,*args):return 'should not run'
            named_steps={'impute':Step(),'scale':Step(),'sampler':Step(),'model':Step()}
        p=Pipe();module.guard_prediction_only(p)
        with self.assertRaises(RuntimeError):p.fit(None)
        for step in p.named_steps.values():
            with self.assertRaises(RuntimeError):step.fit(None)
            with self.assertRaises(RuntimeError):step.fit_resample(None)
    def test_no_implicit_authorization(self):
        with self.assertRaisesRegex(ValueError,'authorize'):module.run(Path('unused'),False)
    def test_pairwise_correlations_preserve_undefined_and_n(self):
        x=pd.DataFrame({'a':[0.,1.,2.,np.nan],'b':[0.,2.,4.,8.],'constant':[1.,1.,1.,1.]})
        rows=module.correlation_rows(x,'software')
        r=next(r for r in rows if r['feature_a']=='a' and r['feature_b']=='b')
        self.assertEqual(r['pairwise_available_n'],3);self.assertAlmostEqual(r['spearman'],1)
        self.assertTrue(all(r['pearson'] is None for r in rows if r['feature_b']=='constant'))
    def test_signed_importance_and_fold_aggregation(self):
        records=[]
        for c in module.CANDIDATES:
            for fold in range(1,11):
                for f,value in [('useful',.1 if fold<6 else .3),('negative',-.2)]:
                    records.append({'candidate':c,'fold':fold,'feature':f,'training_feature_used':True,
                        'raw_validation_distinct_including_missing':2,'effective_validation_constant':False,
                        'metric_summary':{m:{'mean_drop':value,'permutation_population_sd':.05} for m in module.ten.METRICS}})
        rows=module.summarize(records)
        good=next(r for r in rows if r['feature']=='useful');bad=next(r for r in rows if r['feature']=='negative')
        self.assertAlmostEqual(good['mean_importance'],.2);self.assertAlmostEqual(good['fold_population_sd'],.1)
        self.assertEqual(bad['negative_mean_folds'],10);self.assertAlmostEqual(bad['mean_importance'],-.2)
        self.assertEqual(good['folds_ranked_first_including_ties'],10)

if __name__=='__main__':unittest.main()
