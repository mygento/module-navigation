<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

declare(strict_types=1);

namespace Mygento\Navigation\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Mygento\Navigation\Api\MenuRepositoryInterface;
use Mygento\Navigation\Model\EntityResolverPool;
use Mygento\Navigation\Model\FileInfo;
use Mygento\Navigation\Model\Item;
use Mygento\Navigation\Model\ResourceModel\Item\CollectionFactory;

class NavigationMenu implements ResolverInterface
{
    public function __construct(
        private MenuRepositoryInterface $repo,
        private EntityResolverPool $poolResolver,
        private FileInfo $fileInfo,
        private CollectionFactory $factory,
    ) {}

    /**
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     * @param mixed $context
     * @throws GraphQlNoSuchEntityException
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): array {
        $code = $args['code'] ?? null;

        try {
            $menu = $this->repo->getByCode($code);
        } catch (LocalizedException) {
            throw new GraphQlNoSuchEntityException(
                __('Navigation menu "%1" not found or disabled', $code),
            );
        }

        $storeId = (int) $context->getExtensionAttributes()
            ->getStore()
            ->getId();

        $collection = $this->factory->create();
        $collection->fetchItemsWithPositionByMenu((int) $menu->getId());
        $collection->addFieldToFilter('is_active', 1);
        $collection->addFilter('store_id', $storeId);

        $items = [];
        $idsByType = [];

        /** @var Item $item */
        foreach ($collection as $item) {
            $items[] = $item;

            $type = $item->getEntityType();
            $identifier = $item->getEntityIdentifier();

            if (!$type || !$identifier) {
                continue;
            }

            $idsByType[$type][] = (string) $identifier;
        }

        $resolved = $this->resolveEntities($idsByType, $storeId);

        $result = [];

        foreach ($items as $item) {
            $result[] = $this->getEntity($item, $resolved);
        }

        return [
            'code' => $code,
            'items' => $result,
        ];
    }

    /**
     * @param array<string, string[]> $idsByType
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function resolveEntities(
        array $idsByType,
        int $storeId,
    ): array {
        $resolved = [];

        foreach ($idsByType as $type => $ids) {
            $resolver = $this->poolResolver->get($type);

            if (!$resolver) {
                continue;
            }

            $resolved[$type] = $resolver->resolveData(
                array_values(array_unique($ids)),
                $storeId,
            );
        }

        return $resolved;
    }

    /**
     * @param array<string, array<string, array<string, mixed>>> $resolved
     */
    private function getEntity(
        Item $item,
        array $resolved,
    ): array {
        $type = $item->getEntityType();
        $identifier = $item->getEntityIdentifier();

        $customName = $item->getName();
        $customImage = $item->getImage()
                ? $this->fileInfo->getMediaUrl(
                    FileInfo::ITEM_IMAGE_DIR . $item->getImage(),
                )
                : null;
        $entity = [
            'entity_identifier' => $identifier,
            'entity_type' => $type,
            'sort_order' => (int) $item->getData('sort_order'),
            'name' => $customName,
            'link' => $item->getEntityIdentifier(),
            'image' => $customImage,
        ];

        if (!$identifier || !isset($resolved[$type])) {
            return $entity;
        }
        $entity['link'] = null;

        $resolvedEntity = $resolved[$type][$identifier] ?? null;

        if (!$resolvedEntity) {
            $entity['entity_identifier'] = null;

            return $entity;
        }

        $entity = array_merge($entity, $resolvedEntity);
        if (!empty($customName)) {
            $entity['name'] = $customName;
        }
        if (!empty($customImage)) {
            $entity['image'] = $customImage;
        }

        $url = $resolvedEntity['url'] ?? null;

        $entity['link'] = $url !== null && $url !== ''
            ? '/' . ltrim($url, '/')
            : null;

        return $entity;
    }
}
