<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

namespace Mygento\Navigation\Model\Menu;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\Modifier\PoolInterface;
use Magento\Ui\DataProvider\ModifierPoolDataProvider;
use Mygento\Navigation\Model\EntityResolverPool;
use Mygento\Navigation\Model\Item as ItemModel;
use Mygento\Navigation\Model\ResourceModel\Item;
use Mygento\Navigation\Model\ResourceModel\Menu;

class DataProvider extends ModifierPoolDataProvider
{
    /** @var Menu\Collection */
    protected $collection;

    private DataPersistorInterface $dataPersistor;
    private array $loadedData = [];

    /**
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Menu\CollectionFactory $collectionFactory,
        DataPersistorInterface $dataPersistor,
        private Item\CollectionFactory $itemCollectionFactory,
        private EntityResolverPool $entityResolverPool,
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        array $meta = [],
        array $data = [],
        ?PoolInterface $pool = null,
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data, $pool);

        $this->collection = $collectionFactory->create();
        $this->dataPersistor = $dataPersistor;
    }

    public function getData(): array
    {
        if (!empty($this->loadedData)) {
            return $this->loadedData;
        }
        $items = $this->collection->getItems();
        foreach ($items as $model) {
            $data = $model->getData();
            $menuId = (int) $model->getId();
            $data[Menu::MENU_ITEMS] = $menuId ? $this->prepareMenuItems($menuId) : [];
            $this->loadedData[$model->getId()] = $data;
        }
        $data = $this->dataPersistor->get('navigation_menu');
        if (!empty($data)) {
            $model = $this->collection->getNewEmptyItem();
            $model->setData($data);
            $this->loadedData[$model->getId()] = $model->getData();
            $this->dataPersistor->clear('navigation_menu');
        }

        return $this->loadedData;
    }

    private function prepareMenuItems(int $menuId): array
    {
        $collection = $this->itemCollectionFactory->create();
        $collection->fetchItemsWithPositionByMenu($menuId);

        $entityNames = $this->entityResolverPool->resolveNames($this->collectIdsByType($collection));
        $menuItems = [];

        /** @var ItemModel $item */
        foreach ($collection as $item) {
            $type = $item->getEntityType();
            $identifier = $item->getEntityIdentifier();
            $entityName = $type && $identifier !== null && $identifier !== ''
                ? ($entityNames[$type][$identifier] ?? null)
                : null;

            $menuItems[] = [
                'entity_id' => (string) $item->getId(),
                'is_active' => $item->isActive(),
                'name' => $item->getName(),
                'entity_type' => $type,
                'entity_name' => $entityName,
                'position' => (int) $item->getData('sort_order'),
            ];
        }

        return $menuItems;
    }

    private function collectIdsByType(Item\Collection $collection): array
    {
        $idsByType = [];
        /** @var ItemModel $item */
        foreach ($collection as $item) {
            $type = $item->getEntityType();
            $identifier = $item->getEntityIdentifier();
            if (!$type || $identifier === null || $identifier === '') {
                continue;
            }
            $idsByType[$type][] = $identifier;
        }

        return $idsByType;
    }
}
