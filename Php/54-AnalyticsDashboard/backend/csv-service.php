<?php
declare(strict_types=1);

require_once __DIR__ . "/transactions-service.php";

function importTransactionsFromCsv(PDO $db, array $body): array
{
    $file = $_FILES["importFile"] ?? null;
    if (!$file) {
        error_log('ERROR: $_FILES["importFile"] is null. Available keys: ' . implode(', ', array_keys($_FILES)));
        return ["error" => "No file found in request. Use field name 'importFile'"];
    }
    error_log('File received: name=' . $file['name'] . ' size=' . $file['size'] . ' error=' . $file['error'] . ' tmp=' . $file['tmp_name']);
    if ($file["error"] !== UPLOAD_ERR_OK) {
        error_log('ERROR: Upload error code: ' . $file['error']);
        return ["error" => "Upload error code: " . $file['error']];
    }

    try {
        $data = csvFileToArray($file);
        if (count($data) > 0) {
            error_log('First row keys: ' . implode(', ', array_keys($data[0])));
            error_log('First row values: ' . implode(', ', array_values($data[0])));
        }
        $result = batchImportTransactions($db, $data);
        return $result;
    } catch (Throwable $err) {
        error_log('EXCEPTION: ' . $err->getMessage());
        error_log('Stack trace: ' . $err->getTraceAsString());
    }
    return ["error" => "Failed to import csv"];
}

function importCategoriesFromCsv(PDO $db, array $body): array
{
    $file = $_FILES["importFile"] ?? null;
    if (!$file) {
        error_log('ERROR: $_FILES["importFile"] is null. Available keys: ' . implode(', ', array_keys($_FILES)));
        return ["error" => "No file found in request. Use field name 'importFile'"];
    }
    error_log('File received: name=' . $file['name'] . ' size=' . $file['size'] . ' error=' . $file['error'] . ' tmp=' . $file['tmp_name']);
    if ($file["error"] !== UPLOAD_ERR_OK) {
        error_log('ERROR: Upload error code: ' . $file['error']);
        return ["error" => "Upload error code: " . $file['error']];
    }

    try {
        $data = csvFileToArray($file);
        $result = batchImportCategories($db, $data);
        return $result;
    } catch (Throwable $err) {
        error_log('EXCEPTION: ' . $err->getMessage());
        error_log('Stack trace: ' . $err->getTraceAsString());
    }
    return ["error" => "Failed to import csv"];
}

function importAccountsFromCsv(PDO $db, array $body): array
{
    $file = $_FILES["importFile"] ?? null;
    if (!$file) {
        error_log('ERROR: $_FILES["importFile"] is null. Available keys: ' . implode(', ', array_keys($_FILES)));
        return ["error" => "No file found in request. Use field name 'importFile'"];
    }
    error_log('File received: name=' . $file['name'] . ' size=' . $file['size'] . ' error=' . $file['error'] . ' tmp=' . $file['tmp_name']);
    if ($file["error"] !== UPLOAD_ERR_OK) {
        error_log('ERROR: Upload error code: ' . $file['error']);
        return ["error" => "Upload error code: " . $file['error']];
    }

    try {
        $data = csvFileToArray($file);
        $result = batchImportAccounts($db, $data);
        return $result;
    } catch (Throwable $err) {
        error_log('EXCEPTION: ' . $err->getMessage());
        error_log('Stack trace: ' . $err->getTraceAsString());
    }
    return ["error" => "Failed to import csv"];
}

/**
 * Will parse a csv file into an array of associative arrays.
 * Each row becomes ['column_name' => 'value', ...].
 */
function csvFileToArray(array $file): array
{
    if (!is_string($file["tmp_name"]) || empty($file["tmp_name"])) {
        throw new RuntimeException("Missing uploaded file path");
    }

    if (isset($file["error"]) && $file["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("File upload failed");
    }

    if (!is_uploaded_file($file["tmp_name"]) || !is_file($file["tmp_name"])) {
        throw new RuntimeException("File upload failed");
    }

    $fileHandle = null;

    try {
        $fileHandle = fopen($file["tmp_name"], "r");
        $headers = fgetcsv($fileHandle, 0, ',', '"', '');
        if ($headers === false) {
            return [];
        }

        // Fix extra spaces
        $headers = array_map(static function ($header) {
            return is_string($header) ? trim($header) : "";
        }, $headers);

        if (count($headers) === 0) {
            throw new RuntimeException("CSV header is empty");
        }

        $emptyHeaders = array_filter($headers, static function ($header) {
            return empty($header);
        });
        if (!empty($emptyHeaders)) {
            throw new RuntimeException('CSV contains empty header names.');
        }

        if (count($headers) !== count(array_unique($headers))) {
            throw new RuntimeException("CSV header contains duplicate values!");
        }

        $rows = [];
        $headerFieldCount = count($headers);

        while (($row = fgetcsv($fileHandle, 0, ',', '"', '')) !== false) {
            if ($row === [null] || $row === []) {
                continue;
            }
            $rowFieldCount = count($row);

            if ($rowFieldCount < $headerFieldCount) {
                $row = array_pad($row, $headerFieldCount, null);
            } elseif ($rowFieldCount > $headerFieldCount) {
                $row = array_slice($row, 0, $headerFieldCount);
            }

            $rows[] = array_combine($headers, $row);
        }

        return $rows;
    } catch (Throwable $err) {
        error_log("Failed to parse the csv file: " . $err->getMessage());
        throw $err;
    } finally {
        if (is_resource($fileHandle)) {
            fclose($fileHandle);
        }
    }
}

function saveFileToDisk(array $file): string
{
    if ($file && $file["error"] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $dest = $uploadDir . uniqid() . '_' . $file['name'];
        move_uploaded_file($file['tmp_name'], $dest);
        return $dest;
    }
    return "";
}
