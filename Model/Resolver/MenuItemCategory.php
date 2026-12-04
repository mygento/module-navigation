<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

declare(strict_types=1);

namespace Mygento\Navigation\Model\Resolver;

use Magento\CatalogGraphQl\Model\Resolver\CategoriesQuery;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\Resolver\BatchResolverInterface;
use Magento\Framework\GraphQl\Query\Resolver\BatchResponse;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\Uid;

class MenuItemCategory implements BatchResolverInterface
{
    public function __construct(
        private CategoriesQuery $categoriesQuery,
        private Uid $uid,
    ) {}

    public function resolve(ContextInterface $context, Field $field, array $requests): BatchResponse
    {
        $response = new BatchResponse();
        $requestsByCategory = [];
        $info = null;
        foreach ($requests as $request) {
            if ($request->getValue()['entity_type'] !== 'catalog_category' || empty($request->getValue()['entity_identifier'])) {
                $response->addResponse($request, null);
                continue;
            }

            $categoryId = $this->uid->decode($request->getValue()['entity_identifier']);
            $info = $info ?? $request->getInfo();
            $requestsByCategory[$categoryId][] = $request;
        }

        if ($info === null) {
            return $response;
        }

        $ids = array_keys($requestsByCategory);
        $result = $this->categoriesQuery->resolve($field, $context, $info, null, [
            'filters' => ['ids' => ['in' => $ids]],
            'pageSize' => count($ids),
        ]);
        $categories = array_column($result['items'], null, 'id');
        foreach ($requestsByCategory as $id => $categoryRequests) {
            foreach ($categoryRequests as $request) {
                $response->addResponse($request, $categories[$id] ?? null);
            }
        }

        return $response;
    }
}
