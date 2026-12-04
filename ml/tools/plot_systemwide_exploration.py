"""Standalone Matplotlib rendering using isolated plotting dependencies only."""
import argparse
import csv
import json
from importlib.metadata import distributions
from pathlib import Path

import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import numpy as np

parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument('--directory',type=Path,required=True)
args=parser.parse_args()
root=args.directory
with (root/'pca-projection.csv').open(newline='',encoding='utf-8') as f: rows=list(csv.DictReader(f))
with (root/'cluster-assignments.csv').open(newline='',encoding='utf-8') as f: assignments=list(csv.DictReader(f))
assert len(rows)==len(assignments)==455
assert [r['student_class_report_id'] for r in rows]==[r['student_class_report_id'] for r in assignments]
variance=json.loads((root/'pca-explained-variance.json').read_text())['explained_variance_ratio']
x=np.array([float(r['PC1']) for r in rows]);y=np.array([float(r['PC2']) for r in rows])
plt.rcParams.update({'font.family':'DejaVu Sans','svg.hashsalt':'lmms-systemwide-unsupervised-v1','font.size':10})
fig,axes=plt.subplots(2,2,figsize=(14,10),sharex=True,sharey=True,layout='constrained')
colors=['#0072B2','#E69F00','#009E73','#CC79A7','#D55E00','#56B4E9','#666666','#222222']
for ax,k in zip(axes.flat[:3],[2,3,4]):
    labels=np.array([int(r[f'cluster_k{k}']) for r in assignments])
    for j,c in enumerate(sorted(set(labels))):
        mask=labels==c;ax.scatter(x[mask],y[mask],s=23,alpha=.55,color=colors[j],label=f'Cluster {c} (n={int(mask.sum())})',edgecolors='none')
    ax.set_title(f'K-Means k={k} — arbitrary cluster IDs',fontsize=11)
    ax.legend(loc='upper right',fontsize=8)
ax=axes.flat[3];classes=np.array([r['class_report_id'] for r in rows])
for j,c in enumerate(sorted(set(classes))):
    mask=classes==c;ax.scatter(x[mask],y[mask],s=23,alpha=.55,color=colors[j],label=f'{c} (n={int(mask.sum())})',edgecolors='none')
ax.set_title('Anonymous class categories — post-hoc only',fontsize=11);ax.legend(loc='upper right',fontsize=8,ncol=2)
for ax in axes.flat:
    ax.set_xlabel(f'PC1 ({variance[0]*100:.2f}% variance)');ax.set_ylabel(f'PC2 ({variance[1]*100:.2f}% variance)')
    ax.grid(alpha=.18);ax.set_axisbelow(True)
fig.suptitle('LMMS system-wide indicator profiles: 455 student-class rows / 446 students\nExploratory clusters, not academic-risk labels; overlapping points may conceal observations',fontsize=14)
fig.savefig(root/'pca-scatter.png',dpi=160,metadata={'Software':'LMMS exploratory analysis'})
fig.savefig(root/'pca-scatter.svg',metadata={'Date':None,'Creator':'LMMS exploratory analysis'})
plt.close(fig)
import sys
packages={d.metadata['Name']:d.version for d in distributions(path=[sys.path[1]])}
# PYTHONPATH's isolated target is ahead of the original site-packages; record the
# actual plotting dependency directory, not unrelated installed analysis packages.
if not packages or 'matplotlib' not in {k.lower() for k in packages}:
    import os
    packages={d.metadata['Name']:d.version for d in distributions(path=os.environ.get('PYTHONPATH','').split(os.pathsep))}
print(json.dumps({'matplotlib':matplotlib.__version__,'numpy':np.__version__,'packages':dict(sorted(packages.items()))}))
