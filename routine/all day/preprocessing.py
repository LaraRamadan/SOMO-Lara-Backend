import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, RobustScaler


def add_is_weekend(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()
    dt = pd.to_datetime(df["activitydate"])
    df["is_weekend"] = dt.dt.dayofweek.isin([4, 5]).astype(int)
    return df


def add_calories_per_step(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()
    df["calories_per_step"] = np.where(
        df["totalsteps"] > 0,
        df["calories"] / df["totalsteps"],
        0.0,
    )
    return df


def add_steps_diff_user_mean(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()
    user_mean = df.groupby("id")["totalsteps"].transform("mean")
    df["steps_diff_user_mean"] = df["totalsteps"] - user_mean
    return df


def add_calories_diff_user_mean(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()
    user_mean = df.groupby("id")["calories"].transform("mean")
    df["calories_diff_user_mean"] = df["calories"] - user_mean
    return df


def apply_all_features(df: pd.DataFrame) -> pd.DataFrame:
    df = add_is_weekend(df)
    df = add_calories_per_step(df)
    df = add_steps_diff_user_mean(df)
    df = add_calories_diff_user_mean(df)
    return df.drop(columns=["id", "activitydate"], errors="ignore")


def apply_all_features_out_names(transformer, input_features):
    base = [c for c in input_features if c not in ("id", "activitydate")]
    new_cols = [
        "is_weekend",
        "calories_per_step",
        "steps_diff_user_mean",
        "calories_diff_user_mean",
    ]
    return base + new_cols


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