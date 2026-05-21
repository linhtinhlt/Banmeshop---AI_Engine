import numpy as np
import pandas as pd
import os
import joblib
from tensorflow.keras.models import load_model

MODEL_PATH = "models/lstm_fast_items.h5"
SCALER_PATH = "models/scaler.pkl"
ENCODER_PATH = "models/product_encoder.pkl"
LOOKBACK = 12

# 1. Đã thêm "trend" vào danh sách features để đồng bộ với hàm train
feature_cols = [
    "qty", "lag_1", "lag_2", "trend", "rolling_mean",
    "lag_error_1", "lag_error_2", "lag_error_3", "lag_error_4", "rolling_error_mean_4w",
    "month", "quarter", "lag_52"
]

class LSTMService:
    def __init__(self):
        if not os.path.exists(MODEL_PATH): raise ValueError("❌ Chưa có model")
        # Load model không kèm compiled loss nên không sợ lỗi "unknown loss function"
        self.model = load_model(MODEL_PATH, compile=False)
        self.scaler_dict = joblib.load(SCALER_PATH)
        self.le_product = joblib.load(ENCODER_PATH)

    def prepare_data(self, df: pd.DataFrame, product_id):
        pd.set_option('future.no_silent_downcasting', True) # Sửa lỗi fillna downcasting
        df = df.copy().sort_values(["product_id", "week"])
        
        # Ép kiểu float toàn bộ các cột tham gia tính toán
        df["qty"] = df["demand_qty"].fillna(0).astype(float)
        if "quarter" not in df.columns:
            df["quarter"] = pd.to_datetime(df["week"].str.replace("week_", "")).dt.quarter.astype(float)

        if "past_forecast" not in df.columns:
            df["past_forecast"] = df["qty"]
        df["past_forecast"] = df["past_forecast"].fillna(df["qty"]).astype(float)
        
        df["error"] = df["qty"] - df["past_forecast"]
        df["lag_1"] = df["qty"].shift(1)
        df["lag_2"] = df["qty"].shift(2)
        
        # 2. Tính toán "trend" (Gia tốc)
        df["trend"] = df["lag_1"] - df["lag_2"]
        
        df["rolling_mean"] = df["qty"].rolling(3).mean()
        
        for i in range(1, 5):
            df[f"lag_error_{i}"] = df["error"].shift(i).fillna(0)
        df["rolling_error_mean_4w"] = df["error"].rolling(4, min_periods=1).mean().fillna(0)
        df["lag_52"] = df["qty"].shift(52).fillna(0)
        
        # Ép kiểu float cho feature_cols trước khi transform
        df[feature_cols] = df[feature_cols].astype(float)
        df = df.dropna(subset=["lag_1", "lag_2", "rolling_mean"])

        scaler = self.scaler_dict.get(product_id)
        if scaler is None: return None

        # Transform và gán lại với kiểu float để tránh lỗi dtype
        df.loc[df["product_id"] == product_id, feature_cols] = scaler.transform(
            df[df["product_id"] == product_id][feature_cols]
        ).astype(float)
        return df

    def forecast(self, df: pd.DataFrame, product_id: int):
        df_p = self.prepare_data(df, product_id)
        if df_p is None: return 0
        p_data = df_p[df_p["product_id"] == product_id]
        if len(p_data) < LOOKBACK: return 0

        X = p_data[feature_cols].values[-LOOKBACK:].reshape(1, LOOKBACK, len(feature_cols))
        pid_enc = np.array([[self.le_product.transform([product_id])[0]]])
        
        pred = self.model.predict([X, pid_enc], verbose=0)[0][0]
        scaler = self.scaler_dict.get(product_id)
        dummy = np.zeros((1, len(feature_cols)))
        dummy[0][0] = pred
        real = scaler.inverse_transform(dummy)[0][0]
        return float(max(0, real))