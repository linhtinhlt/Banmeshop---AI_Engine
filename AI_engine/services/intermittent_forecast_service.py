import math
import numpy as np

class IntermittentForecastService:
    def forecast(self, history_df, group, product_id=None):
        series = history_df["demand_qty"].values
        non_zero = series[series > 0]

        # ==========================
        # no demand
        # ==========================
        if len(non_zero) == 0:
            return 0

        # ==========================
        # recent zero (4 tuần không bán)
        # ==========================
        recent4 = series[-4:]
        if np.all(recent4 == 0):
            return 0

        # ==========================
        # base qty
        # ==========================
        if group == "CZ":
            raw = np.percentile(non_zero[-12:], 35)
        elif group.endswith("Z"):
            raw = np.percentile(non_zero[-12:], 40)
        else:
            raw = np.percentile(non_zero[-12:], 50)

        # ==========================
        # rolling bias
        # ==========================
        if "past_forecast" in history_df.columns:
            bias_df = history_df.dropna(subset=["past_forecast"]).tail(4)
            if not bias_df.empty:
                actual_sum = bias_df["demand_qty"].sum()
                pred_sum = bias_df["past_forecast"].sum()
                if pred_sum > 0:
                    bias = actual_sum / pred_sum
                    bias = max(0.8, min(bias, 1.2))
                    raw *= bias

        # ==========================
        # CZ protection
        # ==========================
        if group == "CZ":
            recent = series[-8:]
            recent = recent[recent > 0]
            if len(recent) > 0:
                avg = np.mean(recent)
                raw = min(raw, avg * 1.2)

        raw = max(raw, 0)
        return int(math.ceil(raw))