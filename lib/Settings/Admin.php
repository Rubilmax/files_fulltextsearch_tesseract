<?php
declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2018 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Files_FullTextSearch_Tesseract\Settings;


use OCA\Files_FullTextSearch_Tesseract\Service\ConfigService;
use OCP\IL10N;
use OCP\IUser;
use OCP\Settings\DeclarativeSettingsTypes;
use OCP\Settings\IDeclarativeSettingsFormWithHandlers;


/**
 * Class Admin
 *
 * @package OCA\Files_FullTextSearch_Tesseract\Settings
 */
class Admin implements IDeclarativeSettingsFormWithHandlers {

	private const DOCUMENTATION_URL = 'https://github.com/Rubilmax/files_fulltextsearch_tesseract#configure';


	public function __construct(
		private IL10N $l,
		private ConfigService $configService,
	) {
	}


	/**
	 * @return array<string, mixed>
	 */
	public function getSchema(): array {
		return [
			'id' => 'tesseract',
			'priority' => 51,
			'section_type' => DeclarativeSettingsTypes::SECTION_TYPE_ADMIN,
			'section_id' => 'fulltextsearch',
			'storage_type' => DeclarativeSettingsTypes::STORAGE_TYPE_EXTERNAL,
			'title' => $this->l->t('Files - Tesseract OCR'),
			'doc_url' => self::DOCUMENTATION_URL,
			'fields' => [
				$this->field(
					ConfigService::TESSERACT_ENABLED,
					$this->l->t('Enable OCR'),
					$this->l->t('Extract searchable text from images with Apache Tika.'),
				),
				$this->field(
					ConfigService::TESSERACT_PDF,
					$this->l->t('PDF OCR'),
					$this->l->t('Extract searchable text from images embedded in PDFs.'),
				),
			],
		];
	}


	public function getValue(string $fieldId, IUser $user): mixed {
		return $this->configService->getAppValue($fieldId);
	}


	public function setValue(string $fieldId, mixed $value, IUser $user): void {
		$this->configService->setFlag($fieldId, $value);
	}


	/**
	 * @return array<string, mixed>
	 */
	private function field(string $id, string $title, string $description): array {
		return [
			'id' => $id,
			'title' => $title,
			'type' => DeclarativeSettingsTypes::CHECKBOX,
			'default' => (int)$this->configService->getDefaultValue($id),
			'description' => $description,
		];
	}
}
