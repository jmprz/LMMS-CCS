{{ $value === null ? 'Unavailable' : (in_array($metricName, ['f1', 'roc_auc']) ? number_format($value, 3) : number_format(100 * $value, 2).'%') }}
