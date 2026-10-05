import os
import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.preprocessing import OneHotEncoder
from sklearn.compose import ColumnTransformer
from sklearn.pipeline import Pipeline
from sklearn.metrics import mean_absolute_error, r2_score

np.random.seed(42)
os.makedirs("models", exist_ok=True)
N = 600

SUBJECTS= [
    'Education',
    'Business, Management & Accountancy',
    'Science & Technology',
    'Social Sciences & Humanities',
    'Nursing & Health Sciences'
]

print("⏳ Start to generate the synthetic datasets at i-train ang models...\n")

# -------------------------------------------------------------
# 1. RF-1 Initial Assessment
# -------------------------------------------------------------
sub1 = np.random.choice(SUBJECTS, size=N)
eic_workload = np.random.poisson(lam=4, size=N)
avg_eic_dur = np.clip(np.random.normal(loc=3.74, scale=1.2, size=N), 1.0, 10.0)
dur1 = np.clip(np.round(1.0 + (0.45 * eic_workload) + (0.65 * avg_eic_dur) + np.random.normal(0, 0.4, size=N), 1), 1.0, 20.0)

df_rf1 = pd.DataFrame({
    "subject_area": sub1,
    "eic_workload": eic_workload,
    "avg_eic_duration": np.round(avg_eic_dur, 2),
    "duration_days": dur1
})
df_rf1.to_csv("synthetic_rf1_initial_assessment.csv", index=False)

enc_rf1 = OneHotEncoder(sparse_output=False, handle_unknown="ignore")
sub_enc = enc_rf1.fit_transform(df_rf1[["subject_area"]])
X_rf1 = np.hstack([sub_enc, df_rf1[["eic_workload", "avg_eic_duration"]].values])
y_rf1 = df_rf1["duration_days"].values

rf1 = RandomForestRegressor(n_estimators=100, random_state=42)
rf1.fit(X_rf1, y_rf1)
joblib.dump(rf1, "models/rf1_initial_assessment.pkl")
joblib.dump(enc_rf1, "models/rf1_subject_encoder.pkl")
print(f"✅ [1/5] RF-1 Na-train! MAE: {mean_absolute_error(y_rf1, rf1.predict(X_rf1)):.2f} days | R2: {r2_score(y_rf1, rf1.predict(X_rf1)):.2f}")

# -------------------------------------------------------------
# 2. RF-2 Peer Review Early
# -------------------------------------------------------------
sub2 = np.random.choice(SUBJECTS, size=N)
pages2 = np.random.randint(4, 30, size=N)
dur2 = np.clip(np.round(14.0 + (0.65 * pages2) + np.random.normal(0, 2.0, size=N), 1), 10.0, 50.0)
df_rf2_early = pd.DataFrame({"subject_area": sub2, "page_count": pages2, "duration_days": dur2})
df_rf2_early.to_csv("synthetic_rf2_peer_review_early.csv", index=False)

pipe_rf2_early = Pipeline([
    ("prep", ColumnTransformer([("cat", OneHotEncoder(handle_unknown="ignore"), ["subject_area"])], remainder="passthrough")),
    ("rf", RandomForestRegressor(n_estimators=100, random_state=42))
])
pipe_rf2_early.fit(df_rf2_early[["subject_area", "page_count"]], df_rf2_early["duration_days"])
joblib.dump(pipe_rf2_early, "models/rf2_peer_review_early.joblib")
print("✅ [2/5] RF-2 Early Pipeline Na-train at na-save!")

# -------------------------------------------------------------
# 3. RF-2 Peer Review Recalculation
# -------------------------------------------------------------
sub3 = np.random.choice(SUBJECTS, size=N)
pages3 = np.random.randint(4, 30, size=N)
rev_count = np.random.choice([2, 3, 4], p=[0.7, 0.25, 0.05], size=N)
rev_workload = np.clip(np.random.normal(2.5, 1.0, size=N), 0, 7)
rev_avg_dur = np.clip(np.random.normal(21.0, 5.0, size=N), 10, 45)
rev_resp_rate = np.clip(np.random.normal(0.85, 0.10, size=N), 0.5, 1.0)
rev_subj_match = np.clip(np.random.normal(0.88, 0.08, size=N), 0.6, 1.0)

dur3 = (rev_avg_dur * 0.70) + (pages3 * 0.30) + (rev_workload * 1.50) - (rev_resp_rate * 5.0) - (rev_subj_match * 4.0) + (rev_count * 1.20) + np.random.normal(0, 1.5, size=N)
df_rf2_recalc = pd.DataFrame({
    "subject_area": sub3, "page_count": pages3, "reviewer_count": rev_count,
    "reviewer_workload": np.round(rev_workload, 2), "reviewer_avg_duration": np.round(rev_avg_dur, 2),
    "reviewer_response_rate": np.round(rev_resp_rate, 2), "reviewer_subject_match_ratio": np.round(rev_subj_match, 2),
    "duration_days": np.clip(np.round(dur3, 1), 7.0, 60.0)
})
df_rf2_recalc.to_csv("synthetic_rf2_peer_review_recalc.csv", index=False)

pipe_rf2_recalc = Pipeline([
    ("prep", ColumnTransformer([("cat", OneHotEncoder(handle_unknown="ignore"), ["subject_area"])], remainder="passthrough")),
    ("rf", RandomForestRegressor(n_estimators=100, random_state=42))
])
feat_cols = ["subject_area", "page_count", "reviewer_count", "reviewer_workload", "reviewer_avg_duration", "reviewer_response_rate", "reviewer_subject_match_ratio"]
pipe_rf2_recalc.fit(df_rf2_recalc[feat_cols], df_rf2_recalc["duration_days"])
joblib.dump(pipe_rf2_recalc, "models/rf2_peer_review_recalculation.joblib")
print("✅ [3/5] RF-2 Recalculation Pipeline Na-train at na-save!")

# -------------------------------------------------------------
# 4. RF-4 Production
# -------------------------------------------------------------
sub4 = np.random.choice(SUBJECTS, size=N)
pages4 = np.random.randint(4, 30, size=N)
ce_w = np.random.poisson(lam=3, size=N)
ts_w = np.random.poisson(lam=3, size=N)
ce_d = np.clip(np.random.normal(4.5, 1.5, size=N), 1.0, 12.0)
ts_d = np.clip(np.random.normal(3.5, 1.2, size=N), 1.0, 8.0)
dur4 = ce_d + ts_d + (pages4 * 0.25) + (ce_w * 0.50) + (ts_w * 0.50) + np.random.normal(0, 0.8, size=N)

df_rf4 = pd.DataFrame({
    "subject_area": sub4, "number_of_pages": pages4, "twg_copyeditor_workload": ce_w,
    "twg_typesetter_workload": ts_w, "avg_copyediting_duration": np.round(ce_d, 2),
    "avg_typesetter_duration": np.round(ts_d, 2), "duration_days": np.clip(np.round(dur4, 1), 5.0, 30.0)
})
df_rf4.to_csv("synthetic_rf4_production.csv", index=False)

enc_prod = OneHotEncoder(sparse_output=False, handle_unknown="ignore")
sub4_enc = enc_prod.fit_transform(df_rf4[["subject_area"]])
X_rf4 = np.hstack([sub4_enc, df_rf4[["number_of_pages", "twg_copyeditor_workload", "twg_typesetter_workload", "avg_copyediting_duration", "avg_typesetter_duration"]].values])
y_rf4 = df_rf4["duration_days"].values

rf4 = RandomForestRegressor(n_estimators=100, random_state=42)
rf4.fit(X_rf4, y_rf4)
joblib.dump(rf4, "models/production_model.pkl")
joblib.dump(enc_prod, "models/production_subject_encoder.pkl")
print("✅ [4/5] RF-4 Production Model Na-train at na-save!")

# -------------------------------------------------------------
# 5. RF-5 Publication
# -------------------------------------------------------------
sub5 = np.random.choice(SUBJECTS, size=N)
pages5 = np.random.randint(4, 30, size=N)
backlog = np.random.poisson(lam=2, size=N)
staff_w = np.random.poisson(lam=3, size=N)
dur5 = 2.0 + (backlog * 1.5) + (staff_w * 0.8) + (pages5 * 0.1) + np.random.normal(0, 0.5, size=N)

df_rf5 = pd.DataFrame({
    "subject_area": sub5, "number_of_pages": pages5, "issue_volume_backlog": backlog,
    "editorial_indexing_staff_workload": staff_w, "duration_days": np.clip(np.round(dur5, 1), 2.0, 20.0)
})
df_rf5.to_csv("synthetic_rf5_publication.csv", index=False)

enc_pub = OneHotEncoder(sparse_output=False, handle_unknown="ignore")
sub5_enc = enc_pub.fit_transform(df_rf5[["subject_area"]])
X_rf5 = np.hstack([sub5_enc, df_rf5[["number_of_pages", "issue_volume_backlog", "editorial_indexing_staff_workload"]].values])
y_rf5 = df_rf5["duration_days"].values

rf5 = RandomForestRegressor(n_estimators=100, random_state=42)
rf5.fit(X_rf5, y_rf5)
joblib.dump(rf5, "models/publication_model.pkl")
joblib.dump(enc_pub, "models/publication_subject_encoder.pkl")
print("✅ [5/5] RF-5 Publication Model Na-train at na-save!")

print("\n🎉 TAPOS NA! Lahat ng 5 models ay updated na sa loob ng 'models/' folder at nagawa na ang 5 synthetic CSV files!")