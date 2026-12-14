<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

namespace Mygento\Navigation\Model\ResourceModel;

use Magento\Framework\EntityManager\EntityManager;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Mygento\Navigation\Api\Data\MenuInterface;

class Menu extends AbstractDb
{
    public const TABLE_NAME = 'mygento_navigation_menu';
    public const TABLE_ITEMS_NAME = 'mygento_navigation_menu_items';
    public const TABLE_PRIMARY_KEY = 'entity_id';
    public const MENU_ITEMS = 'menu_items';

    public function __construct(
        private EntityManager $entityManager,
        private MetadataPool $metadataPool,
        Context $context,
        ?string $connectionName = null,
    ) {
        parent::__construct($context, $connectionName);
    }

    /**
     * @inheritDoc
     */
    public function getConnection()
    {
        return $this->metadataPool->getMetadata(MenuInterface::class)->getEntityConnection();
    }

    /**
     * @inheritDoc
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function load(AbstractModel $object, $value, $field = null)
    {
        return $this->entityManager->load($object, $value);
    }

    /**
     * @inheritDoc
     */
    public function save(AbstractModel $object)
    {
        $this->entityManager->save($object);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function delete(AbstractModel $object)
    {
        $this->entityManager->delete($object);

        return $this;
    }

    public function fetchCurrentRelations(int $id): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::TABLE_ITEMS_NAME), ['item_id', 'sort_order'])
            ->where('menu_id = :menu_id')
            ->order('sort_order ASC')
            ->order('item_id ASC');

        return $connection->fetchPairs($select, ['menu_id' => $id]);
    }

    public function loadByCode(AbstractModel $object, string $code): AbstractModel
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), [self::TABLE_PRIMARY_KEY])
            ->where('code = :code');

        $menuId = $connection->fetchOne($select, [':code' => $code]);
        if ($menuId) {
            return $this->entityManager->load($object, (int) $menuId);
        }

        return $object;
    }

    /**
     * Initialize resource model
     */
    protected function _construct()
    {
        $this->_init(self::TABLE_NAME, self::TABLE_PRIMARY_KEY);
    }
}
