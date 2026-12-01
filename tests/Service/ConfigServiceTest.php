<?php
declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Files_FullTextSearch_Tesseract\Tests\Service;


use OCA\Files_FullTextSearch_Tesseract\Service\ConfigService;
use OCP\AppFramework\Services\IAppConfig;
use PHPUnit\Framework\TestCase;


class ConfigServiceTest extends TestCase {

	/** @var array<string, string> */
	private array $values;
	private ConfigService $service;


	protected function setUp(): void {
		$this->values = [];
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getAppValueString')->willReturnCallback(
			fn (string $key, string $default): string => $this->values[$key] ?? $default
		);
		$appConfig->method('setAppValueString')->willReturnCallback(
			function (string $key, string $value): bool {
				$changed = ($this->values[$key] ?? null) !== $value;
				$this->values[$key] = $value;

				return $changed;
			}
		);

		$this->service = new ConfigService($appConfig);
	}


	public function testPreservesExistingFlagsAndDefaults(): void {
		self::assertTrue($this->service->isEnabled());
		self::assertFalse($this->service->isPdfEnabled());

		$this->values['tesseract_enabled'] = '0';
		$this->values['tesseract_pdf'] = '1';
		self::assertFalse($this->service->isEnabled());
		self::assertTrue($this->service->isPdfEnabled());
	}

	public function testOnlyFlagsCanBeWritten(): void {
		$this->service->setFlag('tesseract_pdf', true);
		$this->service->setFlag('tesseract_threads', 10);

		self::assertSame(['tesseract_pdf' => '1'], $this->values);
	}
}
