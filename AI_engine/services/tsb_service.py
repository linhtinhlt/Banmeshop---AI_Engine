# tsb_service.py

import numpy as np


class TSBService:
    """
    Teunter–Syntetos–Babai (TSB)
    Cho intermittent demand:
    AZ / BZ / CZ
    """

    def tsb_forecast(
        self,
        series,
        alpha=0.3,
        beta=0.3
    ):

        series = np.array(
            series,
            dtype=float
        )

        if len(series) == 0:
            return 0

        # =========================================
        # INIT
        # =========================================
        demand = series[
            series > 0
        ]

        if len(demand) == 0:
            return 0

        # xác suất bán
        p = np.mean(
            series > 0
        )

        # qty khi bán
        z = np.mean(
            demand
        )

        # =========================================
        # UPDATE
        # =========================================
        for x in series:

            occurrence = (
                1 if x > 0 else 0
            )

            # probability
            p = (

                p

                + alpha

                * (

                    occurrence
                    - p
                )
            )

            # demand size
            if x > 0:

                z = (

                    z

                    + beta

                    * (

                        x
                        - z
                    )
                )

        forecast = p * z

        return float(
            max(
                0,
                forecast
            )
        )

    # =========================================
    # QTY FORECAST
    # =========================================
    def forecast(
        self,
        series
    ):

        try:

            return self.tsb_forecast(
                series
            )

        except:

            return 0

    # =========================================
    # SALE SIGNAL
    # 0 = không bán
    # 1 = có bán
    # =========================================
    def predict_sale(
        self,
        history
    ):

        try:

            if hasattr(
                history,
                "__getitem__"
            ):

                if "demand_qty" in history:

                    series = history[
                        "demand_qty"
                    ].values

                else:

                    series = history

            else:

                series = history

            forecast = self.forecast(
                series
            )

            # =====================================
            # SIGNAL THRESHOLD
            # =====================================
            if forecast >= 0.1:

                return 1

            return 0

        except:

            return 0