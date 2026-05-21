import numpy as np
import pandas as pd
import os
import joblib
from tensorflow.keras.models import Model
from tensorflow.keras.layers import Input, LSTM, Dense, Embedding, Flatten, Concatenate
from tensorflow.keras.optimizers import Adam
import tensorflow.keras.backend as K  # Thêm thư viện backend để viết Custom Loss
from sklearn.preprocessing import MinMaxScaler, LabelEncoder

LOOKBACK = 12
MODEL_PATH = "models/lstm_fast_items.h5"
SCALER_PATH = "models/scaler.pkl"
ENCODER_PATH = "models/product_encoder.pkl"

# 1. Đã thêm "trend" vào danh sách features
feature_cols = [
    "qty", "lag_1", "lag_2", "trend", "rolling_mean",
    "lag_error_1", "lag_error_2", "lag_error_3", "lag_error_4", "rolling_error_mean_4w",
    "month", "quarter", "lag_52"
]

# 2. Viết hàm Asymmetric Loss (Phạt nặng nếu dự báo thiếu hàng)
def asymmetric_mse(y_true, y_pred):
    error = y_true - y_pred
    
    # K.cast() biến điều kiện (error > 0) thành Tensor chứa số 1.0 (nếu True) và 0.0 (nếu False)
    # Nếu thiếu hàng (True): penalty = 1.0 + (2.0 * 1.0) = 3.0
    # Nếu thừa hàng (False): penalty = 1.0 + (2.0 * 0.0) = 1.0
    is_under = K.cast(error > 0, dtype='float32')
    penalty = 1.0 + 0.5 * is_under
    
    return K.mean(penalty * K.square(error))

def train_lstm(df: pd.DataFrame, classification_df: pd.DataFrame):
    print("🔥 TRAINING LSTM (GROUP X) WITH SEASONALITY & ASYMMETRIC LOSS...")
    pd.set_option('future.no_silent_downcasting', True) # Tắt cảnh báo downcast

    df = df.merge(classification_df[["product_id", "Group"]], on="product_id", how="left")
    df = df[df["Group"].fillna("").str.endswith("X")].copy()
    if df.empty: return print("⚠️ Không có sản phẩm nhóm X")

    df = df.sort_values(["product_id", "week"])
    df["qty"] = df["demand_qty"].fillna(0).astype(float) # Ép kiểu float ngay từ đầu
    
    # Feature Engineering
    if "past_forecast" not in df.columns:
        df["past_forecast"] = df["qty"]
    df["past_forecast"] = df["past_forecast"].fillna(df["qty"]).astype(float)
    df["error"] = df["qty"] - df["past_forecast"]

    # Lags & Rolling
    df["lag_1"] = df.groupby("product_id")["qty"].shift(1)
    df["lag_2"] = df.groupby("product_id")["qty"].shift(2)
    
    # 3. Tính toán cột "trend" (Gia tốc)
    df["trend"] = df["lag_1"] - df["lag_2"]
    
    df["rolling_mean"] = df.groupby("product_id")["qty"].transform(lambda x: x.rolling(3).mean())
    for i in range(1, 5):
        df[f"lag_error_{i}"] = df.groupby("product_id")["error"].shift(i).fillna(0)
    df["rolling_error_mean_4w"] = df.groupby("product_id")["error"].transform(
        lambda x: x.rolling(4, min_periods=1).mean()
    ).fillna(0)
    df["lag_52"] = df.groupby("product_id")["qty"].shift(52).fillna(0)

    # Ép kiểu float cho tất cả feature trước khi Scale để tránh lỗi incompatible dtype
    df[feature_cols] = df[feature_cols].astype(float)
    df = df.dropna()

    # Scale & Train
    scaler_dict, scaled_list = {}, []
    for pid in df["product_id"].unique():
        sub = df[df["product_id"] == pid].copy()
        scaler = MinMaxScaler()
        sub[feature_cols] = scaler.fit_transform(sub[feature_cols])
        scaler_dict[pid] = scaler
        scaled_list.append(sub)

    df = pd.concat(scaled_list)
    le = LabelEncoder()
    df["product_encoded"] = le.fit_transform(df["product_id"])

    X_seq, X_pid, y = [], [], []
    for pid in df["product_id"].unique():
        p_data = df[df["product_id"] == pid]
        vals, pid_enc = p_data[feature_cols].values, p_data["product_encoded"].iloc[0]
        if len(vals) <= LOOKBACK: continue
        for i in range(LOOKBACK, len(vals)):
            X_seq.append(vals[i-LOOKBACK:i]); X_pid.append(pid_enc); y.append(vals[i][0])

    # Model
    seq_in = Input(shape=(LOOKBACK, len(feature_cols)))
    pid_in = Input(shape=(1,))
    
    # 4. Thêm Dropout chống học vẹt (Overfitting)
    x = LSTM(64, dropout=0.2, recurrent_dropout=0.2)(seq_in)
    
    p_emb = Flatten()(Embedding(len(le.classes_) + 1, 4)(pid_in))
    model = Model(inputs=[seq_in, pid_in], outputs=Dense(1)(Dense(32, activation="relu")(Concatenate()([x, p_emb]))))
    
    # 5. Compile với Asymmetric Loss
    model.compile(optimizer=Adam(0.001), loss=asymmetric_mse)
    
    model.fit([np.array(X_seq), np.array(X_pid).reshape(-1,1)], np.array(y), epochs=25, batch_size=32, verbose=1)

    os.makedirs("models", exist_ok=True)
    model.save(MODEL_PATH); joblib.dump(scaler_dict, SCALER_PATH); joblib.dump(le, ENCODER_PATH)