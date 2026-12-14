<?php

/**
 * @author Mygento Team
 * @copyright 2023-2026 Mygento (https://www.mygento.com)
 * @package Mygento_Navigation
 */

namespace Mygento\Navigation\Controller\Adminhtml\Item;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Mygento\ImageCommon\Model\Uploader;
use Mygento\Navigation\Api\Data\ItemInterfaceFactory;
use Mygento\Navigation\Api\ItemRepositoryInterface;
use Mygento\Navigation\Controller\Adminhtml\Item;

class Save extends Item
{
    public function __construct(
        private readonly DataPersistorInterface $dataPersistor,
        private readonly ItemInterfaceFactory $entityFactory,
        private Uploader $imageUploader,
        ItemRepositoryInterface $repository,
        Registry $coreRegistry,
        Context $context,
    ) {
        parent::__construct($repository, $coreRegistry, $context);
    }

    /**
     * Save Item action
     *
     * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();
        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }
        $entityId = (int) $this->getRequest()->getParam('id');
        $entity = $this->entityFactory->create();
        if ($entityId) {
            try {
                $entity = $this->repository->getById($entityId);
            } catch (NoSuchEntityException $e) {
                if (!$entity->getId()) {
                    $this->messageManager->addErrorMessage(
                        __('This Item no longer exists')->render(),
                    );

                    return $resultRedirect->setPath('*/*/');
                }
            }
        }
        $normalizedData = $this->normalizeData($data);
        $entity->setData($normalizedData);
        $entity->setImage($this->processImage($normalizedData, 'image') ?? '');

        if (empty($normalizedData['entity_identifier'])) {
            $this->messageManager->addErrorMessage(
                __('The Entity Identifier is required. Please assign an entity.')->render(),
            );
            $this->dataPersistor->set('navigation_item', $normalizedData);

            return $resultRedirect->setPath('*/*/edit', ['id' => $entity->getId()]);
        }

        try {
            $this->repository->save($entity);
            $this->messageManager->addSuccessMessage(
                __('You saved the Item')->render(),
            );
            $this->dataPersistor->clear('navigation_item');
            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['id' => $entity->getId()]);
            }

            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage(
                $e,
                __('Something went wrong while saving the Item')->render(),
            );
        }
        $this->dataPersistor->set('navigation_item', $normalizedData);

        return $resultRedirect->setPath('*/*/edit', ['id' => $this->getRequest()->getParam('id')]);
    }

    private function normalizeData(array $postData): array
    {
        $normalized = $postData;
        if (empty($normalized['entity_id'])) {
            $normalized['entity_id'] = null;
        }
        if (isset($normalized['name']) && $normalized['name'] === '') {
            $normalized['name'] = null;
        }

        return $normalized;
    }

    private function processImage(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        if (!$value) {
            return null;
        }
        if (!is_array($value)) {
            return null;
        }
        $imageName = $value['0']['name'] ?? null;
        if (!$imageName) {
            return null;
        }
        if ($imageName && !isset($value[0]['tmp_name'])) {
            return $imageName;
        }

        return substr(
            $this->imageUploader->moveFileFromTmp($imageName),
            strlen($this->imageUploader->getBasePath()) + 1,
        );
    }
}
