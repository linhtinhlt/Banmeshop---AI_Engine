import pandas as pd
from sklearn.ensemble import RandomForestClassifier


class SaleClassifierService:

    def predict_sale(
        self,
        history: pd.DataFrame
    ):

        history = history.copy()

        history = history.sort_values(
            "week"
        ).reset_index(
            drop=True
        )

        # ====================================
        # MIN DATA
        # ====================================
        if len(history) < 12:
            return 1

        # ====================================
        # TARGET
        # ====================================
        history["target"] = (
            history["demand_qty"] > 0
        ).astype(int)

        # ====================================
        # LAG QTY
        # ====================================
        history["qty_lag_1"] = (
            history["demand_qty"]
            .shift(1)
        )

        history["qty_lag_2"] = (
            history["demand_qty"]
            .shift(2)
        )

        history["qty_lag_4"] = (
            history["demand_qty"]
            .shift(4)
        )

        history["qty_lag_8"] = (
            history["demand_qty"]
            .shift(8)
        )

        # ====================================
        # SALE FLAG
        # ====================================
        history["sale_flag_lag_1"] = (
            history["qty_lag_1"] > 0
        ).astype(int)

        history["sale_flag_lag_2"] = (
            history["qty_lag_2"] > 0
        ).astype(int)

        history["sale_flag_lag_4"] = (
            history["qty_lag_4"] > 0
        ).astype(int)

        # ====================================
        # ROLLING
        # anti leakage
        # ====================================
        history["rolling_qty_4"] = (

            history["demand_qty"]

            .shift(1)

            .rolling(4)

            .mean()
        )

        history["rolling_qty_8"] = (

            history["demand_qty"]

            .shift(1)

            .rolling(8)

            .mean()
        )

        history["sale_ratio_4"] = (

            history["target"]

            .shift(1)

            .rolling(4)

            .mean()
        )

        history["sale_ratio_8"] = (

            history["target"]

            .shift(1)

            .rolling(8)

            .mean()
        )

        # ====================================
        # BURST
        # ====================================
        history["burst_4"] = (

            history["target"]

            .shift(1)

            .rolling(4)

            .sum()
        )

        # ====================================
        # GAP
        # ====================================
        weeks_since = []

        counter = 0

        for qty in history["demand_qty"]:

            weeks_since.append(
                counter
            )

            if qty > 0:

                counter = 0

            else:

                counter += 1

        history[
            "weeks_since_last_sale"
        ] = weeks_since

        history["gap_squared"] = (

            history[
                "weeks_since_last_sale"
            ] ** 2
        )

        # ====================================
        # SEASONALITY
        # ====================================
        history["week_no"] = (
            range(
                len(history)
            )
        )

        history["week_mod_4"] = (

            history["week_no"] % 4
        )

        history["week_mod_8"] = (

            history["week_no"] % 8
        )

        # ====================================
        # FEATURES
        # ====================================
        features = [

            "qty_lag_1",
            "qty_lag_2",
            "qty_lag_4",
            "qty_lag_8",

            "sale_flag_lag_1",
            "sale_flag_lag_2",
            "sale_flag_lag_4",

            "rolling_qty_4",
            "rolling_qty_8",

            "sale_ratio_4",
            "sale_ratio_8",

            "burst_4",

            "weeks_since_last_sale",
            "gap_squared",

            "week_mod_4",
            "week_mod_8"
        ]

        train = (
            history
            .dropna()
            .copy()
        )

        if len(train) < 12:
            return 1

        # ====================================
        # ONLY ONE CLASS
        # ====================================
        unique_classes = set(
            train["target"]
            .unique()
        )

        if len(
            unique_classes
        ) == 1:

            return int(

                list(
                    unique_classes
                )[0]
            )

        # ====================================
        # MODEL
        # ưu tiên recall
        # ====================================
        clf = RandomForestClassifier(

            n_estimators=200,

            max_depth=6,

            min_samples_leaf=1,

            class_weight={
                0: 1,
                1: 4
            },

            random_state=42
        )

        clf.fit(

            train[
                features
            ],

            train[
                "target"
            ]
        )

        # ====================================
        # NEXT WEEK
        # ====================================
        last8 = history.tail(8)

        last1 = int(
            history.tail(1)[
                "demand_qty"
            ].values[0]
        )

        last2 = int(
            history.tail(2)
            .head(1)[
                "demand_qty"
            ].values[0]
        )

        last4 = int(
            history.tail(4)
            .head(1)[
                "demand_qty"
            ].values[0]
        )

        last8_qty = int(
            history.tail(8)
            .head(1)[
                "demand_qty"
            ].values[0]
        )

        gap = int(

            history.tail(1)[

                "weeks_since_last_sale"

            ].values[0]
        )

        if last1 > 0:

            next_gap = 0

        else:

            next_gap = gap + 1

        next_index = len(
            history
        )

        next_row = pd.DataFrame([{

            "qty_lag_1":
            last1,

            "qty_lag_2":
            last2,

            "qty_lag_4":
            last4,

            "qty_lag_8":
            last8_qty,

            "sale_flag_lag_1":
            int(last1 > 0),

            "sale_flag_lag_2":
            int(last2 > 0),

            "sale_flag_lag_4":
            int(last4 > 0),

            "rolling_qty_4":

            last8.tail(4)[
                "demand_qty"
            ].mean(),

            "rolling_qty_8":

            last8[
                "demand_qty"
            ].mean(),

            "sale_ratio_4":

            (

                last8.tail(4)[
                    "demand_qty"
                ] > 0

            ).mean(),

            "sale_ratio_8":

            (

                last8[
                    "demand_qty"
                ] > 0

            ).mean(),

            "burst_4":

            (

                last8.tail(4)[
                    "demand_qty"
                ] > 0

            ).sum(),

            "weeks_since_last_sale":
            next_gap,

            "gap_squared":
            next_gap ** 2,

            "week_mod_4":
            next_index % 4,

            "week_mod_8":
            next_index % 8
        }])

        # ====================================
        # SAFE PROBABILITY
        # ====================================
        classes = list(
            clf.classes_
        )

        proba = clf.predict_proba(
            next_row
        )[0]

        if 1 not in classes:
            return 0

        sale_idx = classes.index(
            1
        )

        sale_prob = proba[
            sale_idx
        ]

        # threshold thấp
        pred = int(
            sale_prob >= 0.35
        )

        return pred