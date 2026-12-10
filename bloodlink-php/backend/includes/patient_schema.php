<?php

function patient_schema_column(mysqli $db, string $table, string $name): ?array
{
    foreach ($db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $column) {
        if ($column['Field'] === $name) {
            return $column;
        }
    }
    return null;
}

/** Ensure patient location fields exist on older installations. */
function ensure_patient_location_columns(mysqli $db): void
{
    foreach ([
        'country' => "VARCHAR(100) NOT NULL DEFAULT 'Bangladesh' AFTER blood_group",
        'district' => 'VARCHAR(100) NULL AFTER country',
        'hospital_map_lat' => 'DECIMAL(10,7) NULL AFTER hospital_location',
        'hospital_map_lng' => 'DECIMAL(10,7) NULL AFTER hospital_map_lat',
    ] as $name => $definition) {
        if (!patient_schema_column($db, 'patient', $name)) {
            $db->query("ALTER TABLE patient ADD COLUMN `$name` $definition");
        }
    }
}

/** Add optional manual institution support to existing patient/request tables. */
function ensure_optional_patient_institution_schema(mysqli $db): void
{
    if (!patient_schema_column($db, 'patient', 'manual_institution_name')) {
        try {
            $db->query('ALTER TABLE patient ADD COLUMN manual_institution_name VARCHAR(255) NULL AFTER institution_id');
        } catch (Throwable $error) {
            if (!patient_schema_column($db, 'patient', 'manual_institution_name')) {
                throw $error;
            }
        }
    }

    foreach (['patient', 'blood_request', 'donation'] as $table) {
        $institutionColumn = patient_schema_column($db, $table, 'institution_id');
        if ($institutionColumn && strtoupper((string) $institutionColumn['Null']) !== 'YES') {
            try {
                $db->query("ALTER TABLE `$table` MODIFY institution_id BIGINT UNSIGNED NULL");
            } catch (Throwable $error) {
                $currentColumn = patient_schema_column($db, $table, 'institution_id');
                if (!$currentColumn || strtoupper((string) $currentColumn['Null']) !== 'YES') {
                    throw $error;
                }
            }
        }
    }
}
