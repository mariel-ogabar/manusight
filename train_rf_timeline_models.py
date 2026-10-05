import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import LabelEncoder
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
import joblib

stages = [
    ('RF1', 'initial_assessment', 'dataset_rf1_initial_assessment.csv'),
    ('RF2', 'peer_review', 'dataset_rf2_peer_review.csv'),
    ('RF3', 'revision', 'dataset_rf3_revision.csv'),
    ('RF4', 'production', 'dataset_rf4_production.csv'),
    ('RF5', 'publication', 'dataset_rf5_publication.csv')
]

print("=== MANUSIGHT RANDOM FOREST REGRESSION MODEL TRAINING ===")

for rf_tag, stage_name, csv_file in stages:
    # 1. Load Dataset
    df = pd.read_csv(csv_file)
    
    # 2. Separate Features (X) and Target (y)
    target_col = [col for col in df.columns if 'duration' in col][0]
    X = df.drop(columns=['manuscript_id', target_col])
    y = df[target_col]
    
    # 3. Label Encoding para sa categorical text columns (e.g. subject_area, complexity)
    encoders = {}
    for col in X.select_dtypes(include=['object']).columns:
        le = LabelEncoder()
        X[col] = le.fit_transform(X[col])
        encoders[col] = le
    
    # 4. 80/20 Train-Test Split
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.20, random_state=42
    )
    
    # 5. Model Initialization (100 Decision Trees, n_estimators=100)
    model = RandomForestRegressor(n_estimators=100, random_state=42)
    model.fit(X_train, y_train)
    
    # 6. Evaluation on 20% Test Set
    y_pred = model.predict(X_test)
    mae = mean_absolute_error(y_test, y_pred)
    rmse = np.sqrt(mean_squared_error(y_test, y_pred))
    r2 = r2_score(y_test, y_pred)
    
    print(f"\n{rf_tag} - {stage_name.upper()}:")
    print(f"  • MAE (Mean Absolute Error):     {mae:.3f} days")
    print(f"  • RMSE (Root Mean Squared Error): {rmse:.3f} days")
    print(f"  • R² Score (Goodness of Fit):     {r2:.3f}")
    
    # 7. Save Model para sa FastAPI Microservice
    joblib.dump(model, f'model_{rf_tag.lower()}_{stage_name}.pkl')
    print(f"  --> Saved as model_{rf_tag.lower()}_{stage_name}.pkl")

print("\nAll 5 Random Forest models successfully trained and serialized!")



