<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FrozenResearchAnalyticsService;
use App\Services\LocalRiskPythonRunner;
use App\Services\StudentRiskFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FrozenResearchAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->mock(StudentRiskFeatureService::class)->shouldNotReceive('build');
    }

    private function saved(string $path): array
    {
        return json_decode(file_get_contents(base_path('ml/results/'.$path)), true, 128, JSON_THROW_ON_ERROR);
    }

    public function test_report_maps_all_saved_evaluation_scopes_without_aggregation(): void
    {
        $report = app(FrozenResearchAnalyticsService::class)->report();
        $baseline = $this->saved('oop-temporal-baseline-v1/manifest.json')['algorithms'];
        $imbalance = $this->saved('oop-temporal-imbalance-v1/manifest.json')['algorithms'];
        $tuning = $this->saved('oop-temporal-svm-tuning-v1/cv-search-results.json');
        foreach ($baseline as $model => $row) {
            $this->assertSame($row['holdout_metrics'], $report['baseline'][$model]);
            $this->assertSame($row['cv_mean_metrics'], $report['baseline_cv'][$model]);
            $this->assertSame($row['cv_std_metrics'], $report['baseline_sd'][$model]);
        }
        $this->assertCount(6, $report['baseline']);
        $this->assertCount(22, $report['imbalance_all']);
        $this->assertSame($imbalance, $report['imbalance_all']);
        $this->assertCount(4, $report['imbalance']);
        foreach ($report['imbalance'] as $row) {
            $original = $imbalance['svm__'.$row['strategy']];
            $this->assertSame($original['holdout_metrics'], $row['holdout']);
            $this->assertSame($original['cv_mean_metrics'], $row['cv']);
            $this->assertSame($original['cv_std_metrics'], $row['cv_sd']);
        }
        $this->assertSame($tuning['configurations'], $report['tuning']);
        $this->assertCount(12, $report['tuning']);
        $this->assertSame(60, array_sum(array_map(fn ($row) => count($row['cv']), $report['tuning'])));
        $this->assertSame($this->saved('oop-temporal-svm-tuning-v1/selection-policy.json'), $report['selection_policy']);
        $this->assertSame($this->saved('oop-temporal-svm-tuning-v1/selected-configurations.json'), $report['tuning_selection']);
        foreach (['final' => 'metrics.json', 'comparator' => 'comparator-metrics.json', 'confusion_matrix' => 'confusion-matrix.json'] as $key => $name) {
            $this->assertSame($this->saved('oop-temporal-final-candidate-v1/'.$name), $report[$key]);
        }
        $this->assertSame(['C' => 1.0, 'gamma' => 'auto'], $report['final']['parameters']);
        $this->assertSame(['C' => 0.5, 'gamma' => 'scale'], $report['comparator']['parameters']);
    }

    public function test_admin_page_labels_cv_holdout_tuning_and_limitations_and_keeps_reads_read_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->get('/local-research-ml/analytics')->assertOk();
        foreach (['Baseline holdout', 'Baseline training CV mean', 'Baseline CV population SD',
            'Untuned SVM holdout', 'Complete 22-combination research results', 'Twelve recorded SVM configurations',
            'Recorded selection policy', 'Tuned balanced-class-weight comparator', 'CV population SD',
            'TN = 12', 'FP = 5', 'FN = 1', 'TP = 4', '36/37', 'Repeated holdout inspection',
            'SMOTE was training-only', 'No external validation', '108 real students', '86 training / 22 holdout'] as $text) {
            $response->assertSee($text);
        }
        $this->assertSame(12, substr_count($response->getContent(), 'data-configuration='));
        $this->assertSame(1, substr_count($response->getContent(), '>Selected final candidate<'));
        $this->assertSame(1, substr_count($response->getContent(), '>Selected tuned comparator<'));
        $this->assertDatabaseCount('student_risk_predictions', 0);
        $this->assertDatabaseCount('student_feature_snapshots', 0);
    }

    public function test_rendered_baseline_and_final_tables_use_the_correct_saved_metric_fields(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/local-research-ml/analytics')->assertOk();
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        $report = app(FrozenResearchAnalyticsService::class)->report();
        $keys = ['accuracy', 'precision', 'recall_sensitivity', 'specificity', 'f1', 'balanced_accuracy', 'roc_auc'];
        $format = fn ($key, $value) => in_array($key, ['f1', 'roc_auc']) ? number_format($value, 3) : number_format(100 * $value, 2).'%';
        $tables = ['Baseline holdout' => $report['baseline'], 'Baseline training CV mean' => $report['baseline_cv'], 'Baseline CV population SD' => $report['baseline_sd']];
        foreach (['holdout_metrics' => 'Recorded holdout', 'cv_mean_metrics' => 'Training CV mean', 'cv_std_metrics' => 'CV population SD'] as $field => $label) {
            $tables['Complete imbalance '.$label] = array_column($report['imbalance_all'], $field);
        }
        foreach ($tables as $scope => $savedRows) {
            $rows = $xpath->query('//table[caption="'.$scope.' performance metrics; positive class At-Risk"]/tbody/tr');
            $this->assertSame(count($savedRows), $rows->length);
            foreach (array_values($savedRows) as $i => $metrics) {
                $cells = $xpath->query('./td', $rows->item($i));
                foreach ($keys as $column => $key) {
                    $this->assertSame($format($key, $metrics[$key]), trim($cells->item($column)->textContent));
                }
            }
        }
        foreach ($report['tuning'] as $configuration) {
            $rows = $xpath->query('//tr[@data-configuration="'.$configuration['configuration_id'].'"]');
            $this->assertSame(1, $rows->length);
            $cells = $xpath->query('./td', $rows->item(0));
            foreach (['recall_sensitivity', 'f1', 'balanced_accuracy', 'roc_auc'] as $column => $key) {
                $expected = $format($key, $configuration['cv_mean_metrics'][$key]).' '.html_entity_decode('&plusmn;').' '.$format($key, $configuration['cv_std_metrics'][$key]);
                $this->assertSame($expected, trim(preg_replace('/\\s+/u', ' ', $cells->item($column + 2)->textContent)));
            }
        }
        foreach (['Final SMOTE candidate CV and holdout metrics' => 'final', 'Tuned balanced-class-weight comparator CV and holdout metrics' => 'comparator'] as $title => $field) {
            $rows = $xpath->query('//table[caption="'.$title.'; positive class At-Risk"]/tbody/tr');
            $this->assertSame(7, $rows->length);
            foreach ($keys as $i => $key) {
                $cells = $xpath->query('./td', $rows->item($i));
                foreach (['cv_mean_metrics', 'cv_std_metrics', 'holdout_metrics'] as $column => $set) {
                    $this->assertSame($format($key, $report[$field][$set][$key]), trim($cells->item($column)->textContent));
                }
            }
        }
    }

    public function test_analytics_remains_admin_and_local_only(): void
    {
        $this->get('/local-research-ml/analytics')->assertRedirect();
        foreach (['student', 'professor'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/local-research-ml/analytics')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/local-research-ml/analytics')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/local-research-ml/analytics')->assertNotFound();
    }

    public function test_new_artifact_integrity_failure_is_safe_without_editing_the_artifact(): void
    {
        $path = base_path('ml/results/oop-temporal-svm-tuning-v1/cv-search-results.json');
        File::partialMock()->shouldReceive('get')->with($path)->once()->andReturn('{"PRIVATE":"CORRUPT CONTENT"}');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/local-research-ml/analytics')
            ->assertStatus(503)->assertSee('Verified recorded research artifacts are unavailable')->assertDontSee('CORRUPT CONTENT');
    }

    public function test_reading_analytics_preserves_frozen_artifacts_configuration_and_baseline(): void
    {
        $folder = base_path('ml/results/oop-temporal-final-candidate-v1');
        $manifest = $this->saved('oop-temporal-final-candidate-v1/manifest.json');
        $paths = [$folder.'/manifest.json', base_path('config/risk_features.php'), base_path('config/risk_target.php'), base_path('docs/research-freeze-v5.md')];
        foreach ($manifest['artifact_sha256'] as $name => $hash) {
            $path = $folder.'/'.$name;
            $this->assertSame($hash, hash_file('sha256', $path));
            $paths[] = $path;
        }
        foreach ($manifest['source_sha256'] as $relative => $hash) {
            $path = base_path($relative);
            $this->assertSame($hash, hash_file('sha256', $path));
            $paths[] = $path;
        }
        $baseline = storage_path('app/risk-datasets/research-snapshots/baseline-v5-20261003-155419');
        foreach (glob($baseline.'/*') as $path) {
            if (is_file($path)) {
                $paths[] = $path;
            }
        }
        $before = array_combine($paths, array_map(fn ($path) => hash_file('sha256', $path), $paths));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/local-research-ml/analytics')->assertOk();
        foreach ($before as $path => $hash) {
            $this->assertSame($hash, hash_file('sha256', $path));
        }
    }
}
