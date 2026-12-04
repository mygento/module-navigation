<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

declare(strict_types=1);

namespace Mygento\Navigation\Model\Resolver;

use Magento\Framework\GraphQl\Query\Resolver\TypeResolverInterface;

class MenuItemType implements TypeResolverInterface
{
    public function resolveType(array $data): string
    {
        return $data['entity_type'] === 'catalog_category'
            ? 'NavigationMenuItemCategory'
            : 'NavigationMenuItemDefault';
    }
}
