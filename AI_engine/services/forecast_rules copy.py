import numpy as np


# Chính sách điều chỉnh dự báo theo nhóm hàng
GROUP_POLICY = {
    "AX": 1.00, "AY": 0.90, "AZ": 0.80,
    "BX": 1.00, "BY": 1.00, "BZ": 1.00,
    "CX": 1.00, "CY": 1.00, "CZ": 1.00
}


# =====================================
# TREND X
# 2 tuần mới vs 2 tuần cũ
# =====================================
def get_x_trend_factor(series):

    if len(series) < 4:
        return 1.0

    old_avg = np.mean(
        series[-4:-2]
    )

    new_avg = np.mean(
        series[-2:]
    )

    if old_avg <= 0:
        return 1.0

    trend = (
        new_avg - old_avg
    ) / old_avg

    # tăng
    if trend >= 0.30:

        return min(
            1.80,
            1 + trend
        )

    # giảm
    elif trend <= -0.30:

        return max(
            0.60,
            1 + trend
        )

    return 1.0


# =====================================
# TREND Y
# 4 tuần mới vs 4 tuần cũ
# =====================================
def get_y_trend_factor(series):

    if len(series) < 8:
        return 1.0

    old_avg = np.mean(
        series[-8:-4]
    )

    new_avg = np.mean(
        series[-4:]
    )

    if old_avg <= 0:
        return 1.0

    trend = (
        new_avg - old_avg
    ) / old_avg

    # tăng
    if trend >= 0.25:

        return min(
            1.50,
            1 + trend
        )

    # giảm
    elif trend <= -0.25:

        return max(
            0.70,
            1 + trend
        )

    return 1.0


def forecast_logic(
    history,
    product_id,
    group,
    best_model,
    lstm,
    tsb,
    stsb,
    intermittent
):

    group = str(
        group
    ).upper()

    demand_series = (
        history["demand_qty"]
        .values
    )

    if len(
        demand_series
    ) == 0:

        return None

    # =====================================
    # ZERO RULE X
    # 2 tuần liên tiếp = 0
    # =====================================
    if group.endswith("X"):

        recent2 = (
            demand_series[-2:]
        )

        if (
            len(recent2) == 2
            and np.all(
                recent2 == 0
            )
        ):

            return {
                "model": "ZERO_RULE_X",
                "forecast": 0
            }

    # =====================================
    # ZERO RULE Y
    # 4 tuần liên tiếp = 0
    # =====================================
    if group.endswith("Y"):

        recent4 = (
            demand_series[-4:]
        )

        if (
            len(recent4) == 4
            and np.all(
                recent4 == 0
            )
        ):

            return {
                "model": "ZERO_RULE_Y",
                "forecast": 0
            }

    # =====================================
    # MODEL EXECUTION
    # =====================================
    if best_model == "INTERMITTENT":

        raw = (
            intermittent.forecast(
                history,
                group,
                product_id
            )
        )

        model = (
            "INTERMITTENT"
        )

    elif best_model == "LSTM":

        raw = (
            lstm.forecast(
                history,
                product_id
            )
        )

        model = (
            "LSTM"
        )

    elif best_model == "STSB":

        raw = (
            stsb.forecast(
                demand_series
            )
        )

        model = (
            "STSB"
        )

    else:

        raw = (
            tsb.forecast(
                demand_series
            )
        )

        model = (
            "TSB"
        )

    # =====================================
    # GROUP POLICY
    # =====================================
    raw *= (
        GROUP_POLICY.get(
            group,
            1.00
        )
    )

    # =====================================
    # TREND CORRECTION
    # X = 2w
    # Y = 4w
    # Z = off
    # =====================================
    trend_factor = 1.0

    if group.endswith("X"):

        trend_factor = (
            get_x_trend_factor(
                demand_series
            )
        )

    elif group.endswith("Y"):

        trend_factor = (
            get_y_trend_factor(
                demand_series
            )
        )

    raw *= trend_factor

    # =====================================
    # FINAL
    # =====================================
    raw = max(
        raw,
        0
    )

    forecast = round(
        raw
    )

    return {
        "model": model,
        "forecast": int(
            forecast
        )
    }