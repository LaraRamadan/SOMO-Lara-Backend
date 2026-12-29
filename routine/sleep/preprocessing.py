import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, RobustScaler


def add_awake_in_bed_min(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()
    if "awake_in_bed_min" not in df.columns:
        df["awake_in_bed_min"] = df["totaltimeinbed"] - df["totalminutesasleep"]
    return df


def apply_all_features(df: pd.DataFrame) -> pd.DataFrame:
    df = add_awake_in_bed_min(df)
    return df.drop(columns=["id", "sleep_day"], errors="ignore")


def apply_all_features_out_names(transformer, input_features):
    base = [c for c in input_features if c not in ("id", "sleep_day")]
    if "awake_in_bed_min" not in base:
        base = base + ["awake_in_bed_min"]
    return base


numeric_pipeline = Pipeline([
    (
        "feature_eng",
        FunctionTransformer(
            apply_all_features,
            validate=False,
            feature_names_out=apply_all_features_out_names,
        ),
    ),
    ("imputer", SimpleImputer(strategy="median").set_output(transform="pandas")),
    ("scaler", RobustScaler()),
])


def columns_name(df):
    return list(df.columns)


def create_preprocessor(df):
    column = columns_name(df)
    return ColumnTransformer(
        transformers=[
            ("num", numeric_pipeline, column),
        ],
        remainder="drop",
    )