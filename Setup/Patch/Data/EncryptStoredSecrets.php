<?php

declare(strict_types=1);

namespace Commerce365\Core\Setup\Patch\Data;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Encrypts the hub Secret Key and the Business Central password and client secret that were saved
 * as plain text, in every scope. Values that already decrypt are left alone, so it is safe to re-run.
 */
class EncryptStoredSecrets implements DataPatchInterface
{
    private const PATHS = [
        'commerce365config_general/hub/hub_secretkey',
        'commerce365config_advanced/bc_config/password',
        'commerce365config_advanced/bc_config/client_secret',
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * @return $this
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($table, ['config_id', 'value'])
                ->where('path IN (?)', self::PATHS)
        );
        foreach ($rows as $row) {
            $value = (string)$row['value'];
            if ($value === '' || $this->isEncrypted($value)) {
                continue;
            }
            $connection->update(
                $table,
                ['value' => $this->encryptor->encrypt($value)],
                ['config_id = ?' => (int)$row['config_id']]
            );
        }

        return $this;
    }

    /**
     * Tells an Encryptor value (<key version>:<cipher version>:<payload>) from a plain secret.
     *
     * @param string $value
     * @return bool
     */
    private function isEncrypted(string $value): bool
    {
        return preg_match('/^\d+:\d+:/', $value) === 1 && $this->encryptor->decrypt($value) !== '';
    }

    /**
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
