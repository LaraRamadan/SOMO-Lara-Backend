<?php

mysqli_report(MYSQLI_REPORT_OFF);

$userName = "root";
$host = "localhost";
$password = "";
$dbName = "somo_db";

$conn = mysqli_connect(
    $host,
    $userName,
    $password,
    $dbName
);

if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());

    http_response_code(500);
    exit("حدث خطأ في الاتصال بقاعدة البيانات.");
}

if (!mysqli_set_charset($conn, "utf8mb4")) {
    error_log("Failed to set database charset: " . mysqli_error($conn));

    http_response_code(500);
    exit("حدث خطأ في إعداد قاعدة البيانات.");
}