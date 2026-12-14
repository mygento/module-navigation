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

class ReadHandler implements ExtensionInterface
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
        if ($entity->getId()) {
            $relations = $this->resource->fetchCurrentRelations((int) $entity->getId());
            $menuItems = [];
            foreach ($relations as $itemId => $position) {
                $menuItems[] = [
                    'entity_id' => (string) $itemId,
                    'position' => (int) $position,
                ];
            }
            $entity->setData(Menu::MENU_ITEMS, $menuItems);
        }

        return $entity;
    }
}
