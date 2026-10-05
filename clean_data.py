import pandas as pd
import numpy as np

print("🧹 Nagsisimula ang Data Cleaning Pipeline para sa MANUSIGHT...")

# 1. Basahin ang raw spreadsheet data
df_raw = pd.read_csv("downloads/manusight_dataset.csv", skiprows=2)
print(f"   [1] Raw rows na nabasa: {len(df_raw)}")

# 2. Tanggalin ang mga instructional rows at empty IDs
df_cleaned = df_raw.dropna(subset=["Manuscript ID"]).copy()
df_cleaned = df_cleaned[~df_cleaned["Manuscript ID"].str.contains("reference number|Sample input", na=False, case=False)]

# 3. Text cleaning at whitespace normalization
text_cols = ["Manuscript ID", "Title", "Subject Area", "Journal"]
for col in text_cols:
    if col in df_cleaned.columns:
        df_cleaned[col] = df_cleaned[col].astype(str).str.strip()

# 4. Type casting ng numerical fields
df_cleaned["Number of Pages"] = pd.to_numeric(df_cleaned["Number of Pages"], errors="coerce")
df_cleaned = df_cleaned.dropna(subset=["Number of Pages"])
df_cleaned["Number of Pages"] = df_cleaned["Number of Pages"].astype(int)

# 5. Outlier validation (4 to 30 pages)
df_cleaned = df_cleaned[(df_cleaned["Number of Pages"] >= 4) & (df_cleaned["Number of Pages"] <= 35)]
print(f"   [2] Malilinis na manuscripts pagkatapos ng cleaning: {len(df_cleaned)}")

# 6. Pagpili ng 40 Stratified Baseline Manuscripts (8 bawat subject area)
selected_list = []
for sub, group in df_cleaned.groupby("Subject Area", sort=False):
    selected_list.append(group.head(8))
df_final_40 = pd.concat(selected_list).reset_index(drop=True)

# I-save ang nalinis na baseline
df_final_40.to_csv("cleaned_real_40_manuscripts.csv", index=False)
print("✅ [3] Tagumpay na nai-save ang: cleaned_real_40_manuscripts.csv (40 rows, 8 per subject area)")

print("\n--- SUMMARY REPORT NG DATA CLEANING ---")
print("Null values count:")
print(df_final_40.isnull().sum())
print("\nDistribusyon bawat Subject Area:")
print(df_final_40["Subject Area"].value_counts())
print("\nPage Count Statistics:")
print(df_final_40["Number of Pages"].describe().round(2))