<?php
declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2018 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Files_FullTextSearch_Tesseract\Service;

use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\GenericEvent;

class ConfigService {

	public const TESSERACT_ENABLED = 'tesseract_enabled';
	public const TESSERACT_PDF = 'tesseract_pdf';

	private const DEFAULTS = [self::TESSERACT_ENABLED => '1', self::TESSERACT_PDF => '0'];

	public function __construct(private IAppConfig $appConfig) {
	}

	public function onGetConfig(GenericEvent $event): void {
		$config = $event->getArgument('config');
		if (is_array($config)) {
			$config['files_fulltextsearch_tesseract'] = [
				'version' => $this->appConfig->getAppValueString('installed_version'),
				'enabled' => $this->getAppValue(self::TESSERACT_ENABLED),
				'pdf' => $this->getAppValue(self::TESSERACT_PDF),
			];
			$event->setArgument('config', $config);
		}
	}

	public function getDefaultValue(string $key): string {
		return self::DEFAULTS[$key] ?? '';
	}

	public function getAppValue(string $key): string {
		return $this->normalizeBoolean($this->appConfig->getAppValueString($key, $this->getDefaultValue($key)));
	}

	public function setFlag(string $key, mixed $value): void {
		if (isset(self::DEFAULTS[$key])) {
			$this->appConfig->setAppValueString($key, $this->normalizeBoolean($value));
		}
	}

	public function isEnabled(): bool {
		return $this->getAppValue(self::TESSERACT_ENABLED) === '1';
	}

	public function isPdfEnabled(): bool {
		return $this->getAppValue(self::TESSERACT_PDF) === '1';
	}

	private function normalizeBoolean(mixed $value): string {
		return in_array($value, [1, '1', true, 'true', 'on'], true) ? '1' : '0';
	}
}
