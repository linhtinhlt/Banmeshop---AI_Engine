import numpy as np


class SaleProbabilityService:

    def predict(
        self,
        demand_series,
        window=12
    ):

        recent = np.array(

            demand_series[-window:]
        )

        if len(
            recent
        ) == 0:

            return 0

        weights = np.arange(

            1,

            len(recent) + 1
        )

        sale_flags = (

            recent > 0

        ).astype(float)

        prob = (

            np.sum(

                sale_flags
                * weights

            )

            /

            np.sum(
                weights
            )
        )

        return max(
            0,
            min(
                prob,
                1
            )
        )