<?php
/**
 * This file is part of the Magento 2 Shipping module of DPD Nederland B.V.
 *
 * Copyright (C) 2019  DPD Nederland B.V.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */
namespace DpdConnect\Shipping\Test\Unit\Helper\Services;

use DpdConnect\Shipping\Helper\DPDClient;
use DpdConnect\Shipping\Helper\DpdSettings;
use DpdConnect\Shipping\Helper\Services\OrderConvertService;
use DpdConnect\Shipping\Helper\Services\OrderService;
use Magento\Catalog\Model\ProductFactory;
use Magento\Framework\App\Helper\Context;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class OrderConvertServiceTest extends TestCase
{
    /**
     * @var OrderConvertService
     */
    private $orderConvertService;

    protected function setUp(): void
    {
        $this->orderConvertService = new OrderConvertService(
            $this->createMock(Context::class),
            $this->createMock(DPDClient::class),
            $this->createMock(OrderService::class),
            $this->createMock(DpdSettings::class),
            $this->createMock(ProductFactory::class),
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testPackageWeightInKilogramsIsMultipliedByHundred(): void
    {
        $package = ['params' => ['weight' => '16', 'weight_units' => 'KILOGRAM']];

        $this->assertSame(1600, $this->orderConvertService->getPackageWeight($package));
    }

    public function testPackageWeightKeepsDecimals(): void
    {
        $package = ['params' => ['weight' => '16.75', 'weight_units' => 'KILOGRAM']];

        $this->assertSame(1675, $this->orderConvertService->getPackageWeight($package));
    }

    public function testPackageWeightInPoundsIsConvertedToKilograms(): void
    {
        $package = ['params' => ['weight' => '10', 'weight_units' => 'POUND']];

        // 10 lb = 4.5359237 kg
        $this->assertSame(454, $this->orderConvertService->getPackageWeight($package));
    }

    public function testPackageWeightReadFromTopLevelKeys(): void
    {
        $package = ['weight' => 2.5, 'weight_units' => 'KILOGRAM'];

        $this->assertSame(250, $this->orderConvertService->getPackageWeight($package));
    }

    public function testPackageWeightDefaultsToKilograms(): void
    {
        $package = ['params' => ['weight' => '3']];

        $this->assertSame(300, $this->orderConvertService->getPackageWeight($package));
    }
}
