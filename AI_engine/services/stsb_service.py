import numpy as np


class STSBService:

    def forecast(
        self,
        series,
        season_length=4
    ):

        series = np.array(
            series,
            dtype=float
        )

        if len(series) < season_length * 2:
            return 0

        demand = series[
            series > 0
        ]

        if len(demand) == 0:
            return 0

        alpha = 0.3
        beta = 0.3

        p = np.mean(
            series > 0
        )

        z = np.mean(
            demand
        )

        season = np.ones(
            season_length
        )

        overall_mean = np.mean(
            demand
        )

        # init seasonal
        for i in range(
            season_length
        ):

            seasonal_values = (
                series[i::season_length]
            )

            seasonal_values = (
                seasonal_values[
                    seasonal_values > 0
                ]
            )

            if len(seasonal_values) > 0:

                season[i] = (
                    np.mean(
                        seasonal_values
                    ) / overall_mean
                )

        for i, x in enumerate(series):

            occ = 1 if x > 0 else 0

            p = p + alpha * (
                occ - p
            )

            if x > 0:

                season_idx = (
                    i % season_length
                )

                deseason = (
                    x / season[season_idx]
                )

                z = z + beta * (
                    deseason - z
                )

        next_idx = (
            len(series) %
            season_length
        )

        forecast = (
            p *
            z *
            season[next_idx]
        )

        return float(
            max(
                0,
                forecast
            )
        )