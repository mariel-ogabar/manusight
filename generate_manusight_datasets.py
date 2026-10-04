import numpy as np
import pandas as pd

np.random.seed(42)
n_samples = 500

subject_areas = [
    'Education',
    'Business, Management & Accountancy',
    'Science & Technology',
    'Social Sciences & Humanities',
    'Nursing & Health Sciences'
]

manuscript_ids = [f"MS-2026-{i:04d}" for i in range(1, n_samples + 1)]
subjects = np.random.choice(subject_areas, size=n_samples)

# Distribution ng Page Lengths 
def get_pages(n):
    choices = [
        np.random.randint(2, 6),    # 1-5 pages (15%)
        np.random.randint(6, 11),   # 6-10 pages (45%)
        np.random.randint(11, 21),  # 11-20 pages (20%)
        np.random.randint(21, 31),  # 21-30 pages (10%)
        np.random.randint(31, 51)   # >30 pages (10%)
    ]
    probs = [0.15, 0.45, 0.20, 0.10, 0.10]
    return [choices[np.random.choice(len(choices), p=probs)] for _ in range(n)]

pages = np.array(get_pages(n_samples))

# ==========================================
# 1. RF1: Initial Assessment Stage (1 - 4.5 days)
# ==========================================
eic_workload = np.random.randint(2, 10, size=n_samples)
compliance_flag = np.random.choice([1, 0], size=n_samples, p=[0.75, 0.25])
s1_dur = [
    round(max(1.0, min(1.2 + (0.03 * p) + (0.12 * w) + (0.0 if c == 1 else 1.2) + np.random.normal(0, 0.2), 4.5)), 1)
    for p, w, c in zip(pages, eic_workload, compliance_flag)
]
df_rf1 = pd.DataFrame({
    'manuscript_id': manuscript_ids,
    'subject_area': subjects,
    'number_of_pages': pages,
    'eic_workload': eic_workload,
    'compliance_flag': compliance_flag,
    'initial_assessment_duration': s1_dur
})

# ==========================================
# 2. RF2: Peer Review Stage (5 - 14 days)
# ==========================================
reviewer_count = np.random.choice([1, 2], size=n_samples, p=[0.35, 0.65])
reviewer_acceptance_time = np.random.choice([1, 2, 3], size=n_samples, p=[0.55, 0.35, 0.10])
reviewer_workload = np.random.randint(1, 6, size=n_samples)
s2_dur = [
    round(max(4.5, 2.8 + rat + (0.7 * rw) + (0.10 * p) + (0.5 * (rc - 1)) + np.random.normal(0, 0.3)), 1)
    for p, rc, rat, rw in zip(pages, reviewer_count, reviewer_acceptance_time, reviewer_workload)
]
df_rf2 = pd.DataFrame({
    'manuscript_id': manuscript_ids,
    'subject_area': subjects,
    'number_of_pages': pages,
    'reviewer_count': reviewer_count,
    'reviewer_acceptance_time': reviewer_acceptance_time,
    'reviewer_workload': reviewer_workload,
    'peer_review_duration': s2_dur
})

# ==========================================
# 3. RF3: Revision Stage (Minor: 4-8 days | Major: 8-15 days)
# ==========================================
revision_complexity = np.random.choice(['Minor', 'Major'], size=n_samples, p=[0.70, 0.30])
revision_cycles = [1 if comp == 'Minor' else np.random.choice([1, 2], p=[0.75, 0.25]) for comp in revision_complexity]
s3_dur = [
    round(max(3.5, min(4.8 + (0.10 * p) + (1.2 * (cyc - 1)) + np.random.normal(0, 0.3), 8.5)), 1)
    if comp == 'Minor' else
    round(max(7.5, 8.5 + (0.20 * p) + (2.5 * (cyc - 1)) + np.random.normal(0, 0.7)), 1)
    for p, comp, cyc in zip(pages, revision_complexity, revision_cycles)
]
df_rf3 = pd.DataFrame({
    'manuscript_id': manuscript_ids,
    'subject_area': subjects,
    'number_of_pages': pages,
    'revision_complexity': revision_complexity,
    'revision_cycles': revision_cycles,
    'revision_duration': s3_dur
})

# ==========================================
# 4. RF4: Production Stage (6 - 15 days)
# ==========================================
twg_c = np.random.randint(2, 9, size=n_samples)
twg_m = np.random.randint(2, 7, size=n_samples)
s4_dur = [
    round(max(5.0, 2.0 + (0.12 * p) + (0.4 if subj == 'Education' else 0.0) + 3.5 + (0.10 * p) + 
              (0.5 if subj == 'Science & Technology' else 0.0) + (0.15 * cw) + (0.10 * mw) + np.random.normal(0, 0.35)), 1)
    for subj, p, cw, mw in zip(subjects, pages, twg_c, twg_m)
]
df_rf4 = pd.DataFrame({
    'manuscript_id': manuscript_ids,
    'subject_area': subjects,
    'number_of_pages': pages,
    'twg_coordinator_workload': twg_c,
    'twg_member_workload': twg_m,
    'production_duration': s4_dur
})

# ==========================================
# 5. RF5: Publication Stage (Batch Scheduling: 15 - 140 days)
# ==========================================
issue_frequency = np.random.choice(['Semi-Annual', 'Quarterly'], size=n_samples, p=[0.75, 0.25])
days_until_issue = [np.random.randint(15, 140) if freq == 'Semi-Annual' else np.random.randint(10, 75) for freq in issue_frequency]
s5_dur = [d_issue + np.random.choice([6, 7], p=[0.6, 0.4]) for d_issue in days_until_issue]
df_rf5 = pd.DataFrame({
    'manuscript_id': manuscript_ids,
    'subject_area': subjects,
    'number_of_pages': pages,
    'issue_frequency': issue_frequency,
    'days_until_scheduled_issue': days_until_issue,
    'publication_duration': s5_dur
})

df_rf1.to_csv('dataset_rf1_initial_assessment.csv', index=False)
df_rf2.to_csv('dataset_rf2_peer_review.csv', index=False)
df_rf3.to_csv('dataset_rf3_revision.csv', index=False)
df_rf4.to_csv('dataset_rf4_production.csv', index=False)
df_rf5.to_csv('dataset_rf5_publication.csv', index=False)
print("5 Datasets successfully generated with 500 rows each!")