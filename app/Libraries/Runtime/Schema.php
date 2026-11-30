<?php
namespace App\Libraries\Runtime;
use PDO;
final class Schema
{
    public const VERSION='heyroom-runtime-1';
    public const TABLES=['runtime_cms_records','runtime_hotels','runtime_room_types','runtime_members','runtime_bookings','runtime_booking_rooms','runtime_promos','runtime_payments','runtime_payment_attempts','runtime_admins','runtime_credentials','runtime_tokens','runtime_media','runtime_properties','runtime_loyalty'];
    public static function create(PDO $db,string $scope): void
    {
        if(!in_array($scope,['backend','frontend'],true))throw new \RuntimeException('invalid-runtime-scope');
        $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
        $tables=$mysql?$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN):$db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        if($tables&&!in_array('runtime_state',$tables,true))throw new \RuntimeException('runtime-target-must-be-empty');
        $suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin':'';
        $db->exec('CREATE TABLE IF NOT EXISTS runtime_state (scope VARCHAR(16) PRIMARY KEY, schema_version VARCHAR(64) NOT NULL, ready INTEGER NOT NULL DEFAULT 0, source_fingerprint CHAR(64), initialized_at VARCHAR(40))'.$suffix);
        $state=$db->query('SELECT * FROM runtime_state')->fetchAll(PDO::FETCH_ASSOC);
        if($state&&(count($state)!==1||$state[0]['scope']!==$scope||$state[0]['schema_version']!==self::VERSION))throw new \RuntimeException('runtime-scope-or-version-conflict');
        if(!$state){$q=$db->prepare('INSERT INTO runtime_state(scope,schema_version,ready) VALUES(?,?,0)');$q->execute([$scope,self::VERSION]);}
        $db->exec('CREATE TABLE IF NOT EXISTS storage_namespaces (namespace VARCHAR(32) PRIMARY KEY)'.$suffix);
        $db->exec('CREATE TABLE IF NOT EXISTS storage_documents (namespace VARCHAR(32) NOT NULL, document_key VARCHAR(191) NOT NULL, data_json LONGTEXT NOT NULL, content_sha256 CHAR(64) NOT NULL, source_sha256 CHAR(64), document_version BIGINT NOT NULL DEFAULT 1, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(namespace,document_key))'.$suffix);
        $db->exec('CREATE TABLE IF NOT EXISTS runtime_values (namespace VARCHAR(32) NOT NULL, document_key VARCHAR(191) NOT NULL, path_hash CHAR(64) NOT NULL, json_pointer LONGTEXT NOT NULL, value_type VARCHAR(16) NOT NULL, value_json LONGTEXT NOT NULL, PRIMARY KEY(namespace,document_key,path_hash))'.$suffix);
        foreach(self::TABLES as $table)$db->exec('CREATE TABLE IF NOT EXISTS '.$table.' (row_id CHAR(64) PRIMARY KEY, namespace VARCHAR(32) NOT NULL, document_key VARCHAR(191) NOT NULL, section_name VARCHAR(16) NOT NULL, record_key LONGTEXT NOT NULL, position_no BIGINT NOT NULL, name LONGTEXT, email LONGTEXT, status LONGTEXT, booking_id LONGTEXT, hotel_id LONGTEXT, member_id LONGTEXT, reference_no LONGTEXT, code LONGTEXT, currency LONGTEXT, amount DECIMAL(30,8), check_in LONGTEXT, check_out LONGTEXT, is_active INTEGER, payload LONGTEXT NOT NULL, content_sha256 CHAR(64) NOT NULL)'.$suffix);
        if($mysql){foreach(['runtime_values',...self::TABLES] as $t){$indexes=$db->query('SHOW INDEX FROM '.$t)->fetchAll(PDO::FETCH_ASSOC);if(!in_array('runtime_document',array_column($indexes,'Key_name'),true))$db->exec('CREATE INDEX runtime_document ON '.$t.' (namespace,document_key)');}}
    }
    public static function state(PDO $db,string $scope,bool $ready=true): array
    {
        $rows=$db->query('SELECT * FROM runtime_state')->fetchAll(PDO::FETCH_ASSOC);
        if(count($rows)!==1||$rows[0]['scope']!==$scope||$rows[0]['schema_version']!==self::VERSION||($ready&&((int)$rows[0]['ready']!==1||!is_string($rows[0]['source_fingerprint'])||!preg_match('/^[a-f0-9]{64}$/D',$rows[0]['source_fingerprint'])||empty($rows[0]['initialized_at']))))throw new \RuntimeException('runtime-not-ready-or-wrong-scope');return $rows[0];
    }
}
