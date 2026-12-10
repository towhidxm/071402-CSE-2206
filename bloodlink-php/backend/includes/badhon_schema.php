<?php

/** Bring older Badhan contact tables up to date without losing stored members. */
function ensure_badhon_member_schema(mysqli $db): void
{
    $phoneColumn = $db->query("SHOW COLUMNS FROM badhon_member LIKE 'phone_number'");
    $phone = $phoneColumn->fetch_assoc();
    $phoneColumn->free();
    if (!$phone) {
        throw new RuntimeException('The badhon_member.phone_number column is missing');
    }
    if ($phone['Null'] !== 'YES') {
        $db->query('ALTER TABLE badhon_member MODIFY phone_number VARCHAR(30) NULL');
    }

    $zoneColumn = $db->query("SHOW COLUMNS FROM badhon_member LIKE 'zone_id'");
    $hasZoneColumn = $zoneColumn->num_rows > 0;
    $zoneColumn->free();
    if (!$hasZoneColumn) {
        $db->query('ALTER TABLE badhon_member ADD COLUMN zone_id INT UNSIGNED NULL AFTER unit_zone');
    }

    $indexes = [];
    $result = $db->query('SHOW INDEX FROM badhon_member');
    while ($index = $result->fetch_assoc()) {
        $name = (string) $index['Key_name'];
        $indexes[$name]['unique'] = (int) $index['Non_unique'] === 0;
        $indexes[$name]['columns'][(int) $index['Seq_in_index']] = (string) $index['Column_name'];
    }
    $result->free();

    foreach ($indexes as $name => $index) {
        $columns = array_values($index['columns']);
        if ($name !== 'PRIMARY' && $index['unique'] && $columns === ['phone_number']) {
            $safeName = str_replace('`', '``', $name);
            $db->query("ALTER TABLE badhon_member DROP INDEX `$safeName`");
        }
    }

    if (isset($indexes['idx_badhon_member_zone_status']) &&
        array_values($indexes['idx_badhon_member_zone_status']['columns']) !== ['zone_id', 'active_status']) {
        $db->query('ALTER TABLE badhon_member DROP INDEX idx_badhon_member_zone_status');
    }
    if (!isset($indexes['idx_badhon_member_zone_status']) ||
        array_values($indexes['idx_badhon_member_zone_status']['columns']) !== ['zone_id', 'active_status']) {
        $db->query('ALTER TABLE badhon_member ADD KEY idx_badhon_member_zone_status (zone_id, active_status)');
    }

    $zoneForeignKey = $db->query(
        "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'badhon_member'
           AND COLUMN_NAME = 'zone_id' AND REFERENCED_TABLE_NAME = 'emergency_zone'"
    );
    $hasZoneForeignKey = $zoneForeignKey->num_rows > 0;
    $zoneForeignKey->free();
    if (!$hasZoneForeignKey) {
        $db->query(
            'ALTER TABLE badhon_member
             ADD CONSTRAINT fk_badhon_member_emergency_zone FOREIGN KEY (zone_id)
             REFERENCES emergency_zone(zone_id) ON UPDATE CASCADE ON DELETE RESTRICT'
        );
    }
}

/** Populate the canonical emergency-zone directory and link every Badhan member to it. */
function sync_badhon_member_zones(mysqli $db): void
{
    $rows = $db->query('SELECT member_id, unit_zone FROM badhon_member')->fetch_all(MYSQLI_ASSOC);
    $insertZone = $db->prepare('INSERT IGNORE INTO emergency_zone (zone_name) VALUES (?)');
    $findZone = $db->prepare('SELECT zone_id FROM emergency_zone WHERE zone_name = ?');
    $linkMember = $db->prepare('UPDATE badhon_member SET zone_id = ? WHERE member_id = ?');
    $unlinkMember = $db->prepare('UPDATE badhon_member SET zone_id = NULL WHERE member_id = ?');

    foreach ($rows as $row) {
        $memberId = (int) $row['member_id'];
        $unitZone = trim((string) ($row['unit_zone'] ?? ''));
        if ($unitZone === '') {
            $unlinkMember->bind_param('i', $memberId);
            $unlinkMember->execute();
            continue;
        }

        $comma = strrpos($unitZone, ',');
        $zoneName = $comma === false ? $unitZone : trim(substr($unitZone, $comma + 1));
        if ($zoneName === '' || ($comma === false && preg_match('/^department(?:al)?\s+zone(?:[\s-]?\d+)?$/i', $zoneName))) {
            $unlinkMember->bind_param('i', $memberId);
            $unlinkMember->execute();
            continue;
        }

        $insertZone->bind_param('s', $zoneName);
        $insertZone->execute();
        $findZone->bind_param('s', $zoneName);
        $findZone->execute();
        $zoneResult = $findZone->get_result();
        $zone = $zoneResult->fetch_assoc();
        $zoneResult->free();
        if (!$zone) {
            throw new RuntimeException('Could not load emergency zone ' . $zoneName);
        }

        $zoneId = (int) $zone['zone_id'];
        $linkMember->bind_param('ii', $zoneId, $memberId);
        $linkMember->execute();
    }

    $insertZone->close();
    $findZone->close();
    $linkMember->close();
    $unlinkMember->close();
}

/** Load the supplied Badhan contact directory once, preserving manual edits on later runs. */
function seed_badhon_members(mysqli $db): void
{
    $path = dirname(__DIR__) . '/sql/badhon_members.sql';
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $path);
    }
    if (!$db->multi_query($sql)) {
        throw new RuntimeException($db->error);
    }

    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
        if (!$db->more_results()) {
            break;
        }
        if (!$db->next_result()) {
            throw new RuntimeException($db->error);
        }
    } while (true);
}
