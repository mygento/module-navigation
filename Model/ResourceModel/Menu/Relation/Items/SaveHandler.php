<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

declare(strict_types=1);

namespace Mygento\Navigation\Model\ResourceModel\Menu\Relation\Items;

use Magento\Framework\EntityManager\Operation\ExtensionInterface;
use Mygento\Navigation\Model\ResourceModel\Menu;

class SaveHandler implements ExtensionInterface
{
    public function __construct(
        private Menu $resource,
    ) {}

    /**
     * @inheritDoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function execute($entity, $arguments = [])
    {
        $menuId = (int) $entity->getId();
        $connection = $this->resource->getConnection();
        $relationTable = $this->resource->getTable(Menu::TABLE_ITEMS_NAME);

        $savedPositions = $this->resource->fetchCurrentRelations($menuId);
        $menuItems = $entity->getData(Menu::MENU_ITEMS);
        $positions = is_array($menuItems) ? $this->mapItemPositions($menuItems) : [];

        $insert = array_diff_key($positions, $savedPositions);
        if ($insert) {
            $rows = [];
            foreach ($insert as $itemId => $sortOrder) {
                $rows[] = [
                    'menu_id' => $menuId,
                    'item_id' => $itemId,
                    'sort_order' => $sortOrder,
                ];
            }
            $connection->insertMultiple($relationTable, $rows);
        }

        foreach ($positions as $itemId => $sortOrder) {
            if (isset($savedPositions[$itemId]) && (int) $savedPositions[$itemId] !== $sortOrder) {
                $connection->update(
                    $relationTable,
                    ['sort_order' => $sortOrder],
                    [
                        'menu_id = ?' => $menuId,
                        'item_id = ?' => $itemId,
                    ],
                );
            }
        }

        $delete = array_diff_key($savedPositions, $positions);
        if ($delete) {
            $connection->delete(
                $relationTable,
                [
                    'menu_id = ?' => $menuId,
                    'item_id IN (?)' => array_keys($delete),
                ],
            );
        }

        return $entity;
    }

    private function mapItemPositions(array $menuItems): array
    {
        $positions = [];
        foreach ($menuItems as $menuItem) {
            if (!is_array($menuItem) || empty($menuItem['entity_id'])) {
                continue;
            }
            $positions[(int) $menuItem['entity_id']] = (int) ($menuItem['position'] ?? 0);
        }

        return $positions;
    }
}
