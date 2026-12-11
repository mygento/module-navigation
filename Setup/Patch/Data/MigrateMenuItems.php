<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

declare(strict_types=1);

namespace Mygento\Navigation\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Mygento\Navigation\Model\ResourceModel\Item;
use Mygento\Navigation\Model\ResourceModel\Menu;

class MigrateMenuItems implements DataPatchInterface
{
    public function __construct(private ModuleDataSetupInterface $moduleDataSetup) {}

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $itemTable = $this->moduleDataSetup->getTable(Item::TABLE_NAME);

        if (
            !$connection->tableColumnExists($itemTable, 'menu')
            || !$connection->tableColumnExists($itemTable, 'sort_order')
        ) {
            return $this;
        }

        $menuTable = $this->moduleDataSetup->getTable(Menu::TABLE_NAME);
        $menuItemsTable = $this->moduleDataSetup->getTable(Menu::TABLE_ITEMS_NAME);

        $select = $connection->select()
            ->from(
                ['item' => $itemTable],
                [
                    'menu_id' => 'item.menu',
                    'item_id' => 'item.entity_id',
                    'sort_order' => 'item.sort_order',
                ],
            )
            ->join(
                ['menu' => $menuTable],
                'menu.entity_id = item.menu',
                [],
            )
            ->joinLeft(
                ['menu_items' => $menuItemsTable],
                'menu_items.menu_id = item.menu AND menu_items.item_id = item.entity_id',
                [],
            )
            ->where('menu_items.menu_id IS NULL');

        $connection->query(
            $connection->insertFromSelect(
                $select,
                $menuItemsTable,
                ['menu_id', 'item_id', 'sort_order'],
            ),
        );

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
