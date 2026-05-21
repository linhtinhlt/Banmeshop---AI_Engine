import pandas as pd
import numpy as np
from services.lstm_service import LSTMService
from services.tsb_service import TSBService
from services.stsb_service import STSBService

class ModelSelectionService:
    def __init__(self):
        self.lstm = LSTMService()
        self.tsb = TSBService()
        self.stsb = STSBService()

    def calc_wape(self, actual, pred):
        actual, pred = np.array(actual), np.array(pred)
        denom = np.sum(np.abs(actual))
        if denom == 0: return 999.0
        return round(np.sum(np.abs(actual - pred)) / denom * 100, 2)

    def evaluate_and_save(self, df, classification_df):
        results = []
        for _, row in classification_df.iterrows():
            pid = row['product_id']
            group = str(row['Group']).upper()
            
            # Mặc định kết quả cho từng nhóm
            best_model = ""
            score = 0.0

            if group.endswith("X"):
                # Nhóm X: Fix cứng LSTM
                best_model = "LSTM"
                score = 0.0 # Hoặc chạy 1 vòng test nhanh để lấy MAPE nếu muốn
            
            else:
                # Nhóm Y/Z: So sánh TSB và STSB (Bỏ HW)
                history = df[df['product_id'] == pid].sort_values('week')
                if len(history) < 10: continue # Không đủ dữ liệu để test

                # Chạy Backtest 4-8 tuần cuối
                actuals, p_tsb, p_stsb = [], [], []
                split = max(len(history) - 8, 1)
                
                for i in range(split, len(history)):
                    train_data = history.iloc[:i]
                    actuals.append(history.iloc[i]['demand_qty'])
                    p_tsb.append(self.tsb.forecast(train_data['demand_qty'].values))
                    p_stsb.append(self.stsb.forecast(train_data['demand_qty'].values))
                
                wape_tsb = self.calc_wape(actuals, p_tsb)
                wape_stsb = self.calc_wape(actuals, p_stsb)
                
                best_model = "TSB" if wape_tsb < wape_stsb else "STSB"
                score = min(wape_tsb, wape_stsb)

            results.append({
                "product_id": pid,
                "product_group": group,
                "best_model": best_model,
                "metric_name": "WAPE" if not group.endswith("X") else "FIXED",
                "metric_score": score
            })
            
        return pd.DataFrame(results)