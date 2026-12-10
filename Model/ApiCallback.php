<?php

namespace DpdConnect\Shipping\Model;

use DpdConnect\Shipping\Api\ApiCallbackInterface;
use DpdConnect\Shipping\Helper\DpdSettings;
use DpdConnect\Shipping\Helper\Services\ShipmentLabelService;
use DpdConnect\Shipping\Services\BatchManager;
use DpdConnect\Shipping\Services\ShipmentManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;

class ApiCallback implements ApiCallbackInterface
{
    /**
     * @var BatchManager
     */
    private $batchManager;

    /**
     * @var OrderCollectionFactory
     */
    private $orderCollectionFactory;
    /**
     * @var ShipmentLabelService
     */
    private $shipmentLabelService;
    /**
     * @var ShipmentManager
     */
    private $shipmentManager;
    /**
     * @var DpdSettings
     */
    private $dpdSettings;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * ApiCallback constructor.
     * @param BatchManager $batchManager
     * @param OrderCollectionFactory $orderCollectionFactory
     * @param ShipmentLabelService $shipmentLabelService
     * @param ShipmentManager $shipmentManager
     * @param DpdSettings $dpdSettings
     * @param RequestInterface $request
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        BatchManager $batchManager,
        OrderCollectionFactory $orderCollectionFactory,
        ShipmentLabelService $shipmentLabelService,
        ShipmentManager $shipmentManager,
        DpdSettings $dpdSettings,
        RequestInterface $request,
        ResourceConnection $resourceConnection
    ) {
        $this->batchManager = $batchManager;
        $this->orderCollectionFactory = $orderCollectionFactory;
        $this->shipmentLabelService = $shipmentLabelService;
        $this->shipmentManager = $shipmentManager;
        $this->dpdSettings = $dpdSettings;
        $this->request = $request;
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * @return mixed
     */
    public function sendCallback()
    {
        if (!$this->dpdSettings->isSetFlag(DpdSettings::API_ASYNC_ENABLED)) {
            throw new WebapiException(
                __('Request does not match any route.'),
                0,
                WebapiException::HTTP_NOT_FOUND
            );
        }

        $expectedToken = $this->dpdSettings->getStoredCallbackToken();
        $providedToken = (string)$this->request->getParam('token');
        if (empty($expectedToken) || !hash_equals((string)$expectedToken, $providedToken)) {
            throw new WebapiException(
                __('Request does not match any route.'),
                0,
                WebapiException::HTTP_NOT_FOUND
            );
        }

        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        $jobId = $data['jobid'];
        $parcelNumber = $data['shipment']['trackingInfo']['parcelNumbers'][0];
        $shipmentIdentifier = $data['shipment']['trackingInfo']['shipmentIdentifier'];
        $isReturn = $data['shipment']['product']['productCode'] === 'RETURN';
        $errors = $data['error'];

        $orderCollection = $this->orderCollectionFactory->create();
        /** @var Order $order */
        $job = $this->batchManager->getJobById($jobId);
        if (null === $job) {
            return;
        }

        // The order and shipment come from the job, set when the job was created,
        // never from the request body: the body is attacker-controlled and would
        // let anyone target any order.
        if (!$job->getOrderId() || !$job->getShipmentId()) {
            return;
        }

        // DPD retries callbacks, and replaying one would insert a second
        // label/tracking row for the same order: the table has no unique key.
        if ($job->getStatus() === BatchManager::STATUS_SUCCESS) {
            return;
        }

        $batch = $this->batchManager->getBatchById($job->getBatchId());

        $order = $orderCollection->addFieldToFilter('entity_id', $job->getOrderId())->getFirstItem();
        $shipment = $order->getShipmentsCollection()->getItemById($job->getShipmentId());

        $hasErrors = count($errors) > 0;

        // Fetch the label before the transaction opens, so a slow DPD response
        // never keeps a database transaction waiting.
        $label = $hasErrors ? null : $this->shipmentLabelService->getLabel($parcelNumber);

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            if ($hasErrors) {
                $batch->setStatus(BatchManager::STATUS_FAILED);
                $job->setStatus(BatchManager::STATUS_FAILED);
                $batch->getResource()->save($batch);
                $job->getResource()->save($job);
                $connection->commit();
                return;
            }

            $this->shipmentLabelService->saveLabel($order, $shipment, $shipmentIdentifier, [$parcelNumber], $label, $isReturn);

            $this->shipmentManager->addTrackingNumbersToShipment($shipment, [$parcelNumber]);

            $job->setStatus(BatchManager::STATUS_SUCCESS);
            $batch->setStatus(BatchManager::STATUS_SUCCESS);
            $batch->getResource()->save($batch);
            $job->getResource()->save($job);
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
        return;
    }
}
