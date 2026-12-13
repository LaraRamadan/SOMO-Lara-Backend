<?php

require_once __DIR__ . '/../../config/database.php';

class RiskIndicator
{
    private mysqli $conn;

    public function __construct()
    {
        global $conn;

        $this->conn = $conn;
    }

    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO risk_indicators
            (
                user_id,
                risk_score,
                risk_level,
                prediction_horizon,
                main_factors,
                model_version,
                generated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'RiskIndicator create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $userId = (int) $data['user_id'];
        $riskScore = (float) $data['risk_score'];
        $riskLevel = (string) $data['risk_level'];
        $predictionHorizon = (string) $data['prediction_horizon'];

        $mainFactors = json_encode(
            $data['main_factors'] ?? [],
            JSON_UNESCAPED_UNICODE
        );

        if ($mainFactors === false) {
            error_log('RiskIndicator main_factors JSON encoding failed');
            mysqli_stmt_close($stmt);

            return false;
        }

        $modelVersion = (string) $data['model_version'];
        $generatedAt = (string) $data['generated_at'];

        mysqli_stmt_bind_param(
            $stmt,
            'idsssss',
            $userId,
            $riskScore,
            $riskLevel,
            $predictionHorizon,
            $mainFactors,
            $modelVersion,
            $generatedAt
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'RiskIndicator create execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }

    public function findByUserId(int $userId): array
    {
        $sql = "
            SELECT
                risk_id,
                user_id,
                risk_score,
                risk_level,
                prediction_horizon,
                main_factors,
                model_version,
                generated_at,
                created_at
            FROM risk_indicators
            WHERE user_id = ?
            ORDER BY generated_at DESC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'RiskIndicator findByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'RiskIndicator findByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'RiskIndicator findByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $indicators = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $indicators;
    }

    public function findLatestByUserId(int $userId): ?array
    {
        $sql = "
            SELECT
                risk_id,
                user_id,
                risk_score,
                risk_level,
                prediction_horizon,
                main_factors,
                model_version,
                generated_at,
                created_at
            FROM risk_indicators
            WHERE user_id = ?
            ORDER BY generated_at DESC
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'RiskIndicator findLatestByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return null;
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'RiskIndicator findLatestByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'RiskIndicator findLatestByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $indicator = mysqli_fetch_assoc($result);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $indicator ?: null;
    }
}