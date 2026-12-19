import numpy as np
import pandas as pd
from sklearn.base import BaseEstimator, TransformerMixin
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, OneHotEncoder, RobustScaler


class IQRClipper(BaseEstimator, TransformerMixin):
    def __init__(self, factor=1.5):
        self.factor = factor

    def fit(self, x, y=None):
        if hasattr(x, "columns"):
            self.feature_names_in_ = np.asarray(x.columns, dtype=object)
        x_arr = np.asarray(x, dtype=float)
        self.n_features_in_ = x_arr.shape[1]
        q1 = np.nanpercentile(x_arr, 25, axis=0)
        q3 = np.nanpercentile(x_arr, 75, axis=0)
        iqr = q3 - q1
        self.lower_ = q1 - self.factor * iqr
        self.upper_ = q3 + self.factor * iqr
        return self

    def transform(self, x):
        x_arr = np.asarray(x, dtype=float)
        return np.clip(x_arr, self.lower_, self.upper_)

    def get_feature_names_out(self, input_features=None):
        if input_features is not None:
            return np.asarray(input_features, dtype=object)
        return getattr(self, "feature_names_in_", np.array([], dtype=object))


# feature eng
def add_bilirubin_features(df):
    df = df.copy()
    df["indirect_bilirubin"] = df["total_bilirubin"] - df["direct_bilirubin"]
    df["direct_to_total_ratio"] = df["direct_bilirubin"] / (
        df["total_bilirubin"] + 1e-5
    )
    return df


def add_ast_alt_features(df):
    df = df.copy()
    df["ast_alt_ratio"] = df["sgot_aspartate_aminotransferase"] / (
        df["sgpt_alamine_aminotransferase"] + 1e-5
    )
    return df


def add_globulin_feature(df):
    df = df.copy()
    df["globulin"] = df["alb_albumin"] / (
        df["albumin_globulin_ratio"] + 1e-5
    )
    return df


def apply_all_features(df):
    df = add_bilirubin_features(df)
    df = add_ast_alt_features(df)
    df = add_globulin_feature(df)
    return df


def apply_all_features_out_names(transformer, input_features):
    new_cols = [
        "indirect_bilirubin",
        "direct_to_total_ratio",
        "ast_alt_ratio",
        "globulin",
    ]
    return list(input_features) + new_cols


numeric_pipeline = Pipeline([
    ("imputer", SimpleImputer(strategy="median").set_output(transform="pandas")),
    (
        "feature_eng",
        FunctionTransformer(
            apply_all_features,
            validate=False,
            feature_names_out=apply_all_features_out_names,
        ),
    ),
    ("clipper", IQRClipper(factor=3)),
    ("scaler", RobustScaler()),
])


def clean_text_cols(df):
    df = df.copy()
    for col in df.columns:
        mask = df[col].notna()
        df.loc[mask, col] = df.loc[mask, col].astype(str).str.strip().str.lower()
    return df


categorical_pipeline = Pipeline([
    (
        "clean_text",
        FunctionTransformer(
            clean_text_cols, validate=False, feature_names_out="one-to-one"
        ),
    ),
    ("imputer", SimpleImputer(strategy="most_frequent")),
    (
        "encoder",
        OneHotEncoder(
            drop="first", handle_unknown="ignore", sparse_output=False
        ),
    ),
])


def selectdatatype(df):
    numeric_var = []
    categoric_var = []
    for i in df.columns:
        if df[i].nunique() < 10 or df[i].dtype in ["object", "category", "bool"]:
            categoric_var.append(i)
        else:
            numeric_var.append(i)
    return numeric_var, categoric_var


def create_preprocessor(df):
    numeric_var, categoric_var = selectdatatype(df)
    return ColumnTransformer(
        transformers=[
            ("num", numeric_pipeline, numeric_var),
            ("cat", categorical_pipeline, categoric_var),
        ],
        remainder="drop",
    )