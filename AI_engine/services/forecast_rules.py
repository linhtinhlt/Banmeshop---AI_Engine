import numpy as np


# Chính sách điều chỉnh dự báo theo nhóm hàng
GROUP_POLICY = {
    "AX": 1.00, "AY": 0.90, "AZ": 0.80,
    "BX": 1.00, "BY": 1.00, "BZ": 1.00,
    "CX": 1.00, "CY": 1.00, "CZ": 1.00
}


# =====================================
# X GROUP
# trend 2 tuần mới vs 2 tuần cũ
# chỉ kìm forecast nếu quá cao
# =====================================
def correct_x_forecast(
    raw,
    demand_series
):

    if len(demand_series) < 6:
        return raw

    # dùng 3 tuần cũ + 3 tuần mới
    old_avg = np.mean(
        demand_series[-6:-3]
    )

    new_avg = np.mean(
        demand_series[-3:]
    )

    if old_avg <= 0:
        return raw

    trend_ratio = (
        new_avg / old_avg
    )

    # X group rất ổn định
    # chỉ cho forecast vượt trend 10%
    max_allowed = (
        old_avg
        * trend_ratio
        * 1.10
    )

    if raw > max_allowed:
        raw = max_allowed

    return raw


# =====================================
# Y GROUP
# so với trung bình 4 tuần
# chỉ kìm forecast nếu quá cao
# =====================================
def correct_y_forecast(
    raw,
    demand_series
):

    if len(demand_series) < 4:
        return raw

    avg4 = np.mean(
        demand_series[-4:]
    )

    if avg4 <= 0:
        return raw

    max_allowed = (
        avg4 * 1.5
    )

    if raw > max_allowed:

        raw = max_allowed

    return raw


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

        raw = intermittent.forecast(
            history,
            group,
            product_id
        )

        model = "INTERMITTENT"

    elif best_model == "LSTM":

        raw = lstm.forecast(
            history,
            product_id
        )

        model = "LSTM"

    elif best_model == "STSB":

        raw = stsb.forecast(
            demand_series
        )

        model = "STSB"

    else:

        raw = tsb.forecast(
            demand_series
        )

        model = "TSB"

    # =====================================
    # GROUP POLICY
    # =====================================
    raw *= GROUP_POLICY.get(
        group,
        1.00
    )

    # =====================================
    # X CORRECTION
    # =====================================
    if group.endswith("X"):

        raw = correct_x_forecast(
            raw,
            demand_series
        )

    # =====================================
    # Y CORRECTION
    # =====================================
    elif group.endswith("Y"):

        raw = correct_y_forecast(
            raw,
            demand_series
        )

    # Z = giữ nguyên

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