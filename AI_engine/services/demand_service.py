import pandas as pd

from services.lstm_service import LSTMService
from services.tsb_service import TSBService
from services.stsb_service import STSBService

from services.intermittent_forecast_service import (
    IntermittentForecastService
)

from services.forecast_rules import (
    forecast_logic
)

from services.sale_classifier_service import (
    SaleClassifierService
)

from services.model_loader import (
    ModelLoader
)


class DemandService:

    def __init__(self):

        # CORE
        self.lstm = LSTMService()

        self.tsb = TSBService()

        self.stsb = STSBService()

        self.intermittent = (
            IntermittentForecastService()
        )

        # SUPPORT
        self.sale_classifier = (
            SaleClassifierService()
        )

        # LOAD MODEL FROM DB
        self.model_loader = (
            ModelLoader()
        )

    def forecast_product(
        self,
        df,
        product_id,
        classification_df
    ):

        # ============================
        # GROUP
        # ============================
        row = classification_df[
            classification_df[
                "product_id"
            ] == product_id
        ]

        if row.empty:
            return None

        group = str(

            row[
                "Group"
            ].values[0]

        ).upper()

        # ============================
        # HISTORY
        # ============================
        history = (

            df[

                df[
                    "product_id"
                ] == product_id

            ]

            .sort_values(
                "week"
            )
        )

        if history.empty:
            return None

        # ============================
        # SALE FLAG
        # ============================
        if group.endswith("X"):

            sale_flag = 1

        elif group.endswith("Y"):

            sale_flag = (

                self.sale_classifier
                .predict_sale(
                    history
                )
            )

        elif group.endswith("Z"):

            sale_flag = (

                self.tsb
                .predict_sale(
                    history
                )
            )

        else:

            sale_flag = 1

        # ============================
        # NO SALE
        # ============================
        if sale_flag == 0:

            return {

                "product_id":
                product_id,

                "group":
                group,

                "model":
                "SALE_FILTER",

                "sale_flag":
                0,

                "forecast":
                0
            }

        # ============================
        # BZ CZ
        # signal only
        # ============================
        if group in [

            "BZ",
            "CZ"
        ]:

            return {

                "product_id":
                product_id,

                "group":
                group,

                "model":
                "SIGNAL_POLICY",

                "sale_flag":
                1,

                "forecast":
                1
            }

        # ============================
        # LOAD MODEL FROM DB ONLY
        # ============================
        best_model = (

            self.model_loader
            .get_best_model(
                product_id
            )
        )

        if not best_model:

            print(
                f"⚠ No model in DB: {product_id}"
            )

            return None

        # ============================
        # FORECAST
        # ============================
        result = (

            forecast_logic(

                history=history,

                product_id=product_id,

                group=group,

                best_model=best_model,

                lstm=self.lstm,

                tsb=self.tsb,

                stsb=self.stsb,

                intermittent=self.intermittent
            )
        )

        if result is None:
            return None

        # ============================
        # OUTPUT
        # ============================
        return {

            "product_id":
            product_id,

            "group":
            group,

            "model":
            result[
                "model"
            ],

            "sale_flag":
            1,

            "forecast":
            result[
                "forecast"
            ]
        }

    def forecast_all(
        self,
        df,
        classification_df
    ):

        results = []

        product_ids = (

            df[
                "product_id"
            ]

            .unique()
        )

        for pid in product_ids:

            result = (

                self
                .forecast_product(

                    df,

                    pid,

                    classification_df
                )
            )

            if result:

                results.append(
                    result
                )

        return results